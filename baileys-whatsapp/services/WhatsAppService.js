import makeWASocket, {
    Browsers,
    DisconnectReason,
    fetchLatestWaWebVersion
} from 'baileys';

import { Boom } from '@hapi/boom';
import pino from 'pino';
import axios from 'axios';
import https from 'https';

import {
    use_baileys_database_auth_state,
    delete_baileys_database_auth_state
} from './BaileysDatabaseAuthState.js';

const https_agent = new https.Agent({
    rejectUnauthorized: false
});

const axios_config = {
    httpsAgent: https_agent
};

export const clients = {};

const initializing_clients = {};
const runtime_contacts = {};
const runtime_chats = {};
const runtime_messages = {};
const runtime_lid_mappings = {};

const reconnect_retry_counts = {};
const authentication_retry_counts = {};

const maximum_reconnect_retries = 20;
const maximum_authentication_retries = 3;

function clean_phone_number(value) {
    return String(value || '').replace(/[^0-9]/g, '');
}

function is_manual_authentication(authentication_method) {
    return ['qr', 'pairing_code'].includes(authentication_method);
}

function get_retry_key(phone, authentication_method) {
    return phone + ':' + authentication_method;
}

function clear_authentication_retry_count(phone, authentication_method = null) {
    if (authentication_method) {
        delete authentication_retry_counts[get_retry_key(phone, authentication_method)];

        return;
    }

    for (const key of Object.keys(authentication_retry_counts)) {
        if (key.startsWith(phone + ':')) {
            delete authentication_retry_counts[key];
        }
    }
}

function clear_reconnect_retry_count(phone) {
    delete reconnect_retry_counts[phone];
}

function should_retry_manual_authentication(phone, status_code, authentication_method) {
    if (! is_manual_authentication(authentication_method)) {
        return false;
    }

    if (status_code !== 428) {
        return false;
    }

    const retry_key = get_retry_key(phone, authentication_method);

    authentication_retry_counts[retry_key] = authentication_retry_counts[retry_key] || 0;

    if (authentication_retry_counts[retry_key] >= maximum_authentication_retries) {
        return false;
    }

    authentication_retry_counts[retry_key]++;

    return true;
}

function get_authentication_retry_attempt(phone, authentication_method) {
    const retry_key = get_retry_key(phone, authentication_method);

    return authentication_retry_counts[retry_key] || 0;
}

function should_reconnect_existing_session(phone, status_code, authentication_method) {
    if (is_manual_authentication(authentication_method)) {
        return false;
    }

    if (status_code === DisconnectReason.loggedOut || status_code === 401) {
        return false;
    }

    if (status_code === DisconnectReason.forbidden || status_code === 403) {
        return false;
    }

    reconnect_retry_counts[phone] = reconnect_retry_counts[phone] || 0;

    if (reconnect_retry_counts[phone] >= maximum_reconnect_retries) {
        return false;
    }

    reconnect_retry_counts[phone]++;

    return true;
}

function ensure_runtime_store(phone) {
    if (! runtime_contacts[phone]) {
        runtime_contacts[phone] = {};
    }

    if (! runtime_chats[phone]) {
        runtime_chats[phone] = {};
    }

    if (! runtime_messages[phone]) {
        runtime_messages[phone] = {};
    }

    if (! runtime_lid_mappings[phone]) {
        runtime_lid_mappings[phone] = {};
    }
}

function safe_close_socket(socket, reason = 'socket_closed') {
    try {
        if (socket?.end) {
            socket.end(new Error(reason));

            return;
        }

        if (socket?.ws?.close) {
            socket.ws.close();
        }
    } catch (error) {
        console.error('[global] failed to close socket:', error.message);
    }
}

function destroy_client(phone, reason = 'destroyed') {
    const client = clients[phone];

    if (! client) {
        return;
    }

    client.intentional_close = true;

    if (client.pairing_code_timer) {
        clearTimeout(client.pairing_code_timer);
        client.pairing_code_timer = null;
    }

    safe_close_socket(client.socket, reason);

    delete clients[phone];
}

export function normalize_jid(value) {
    if (! value) {
        return null;
    }

    let jid = String(value).trim();

    if (! jid) {
        return null;
    }

    if (jid.includes('@c.us')) {
        return jid.replace('@c.us', '@s.global.net');
    }

    if (jid.includes('@')) {
        return jid;
    }

    jid = jid.replace(/[^0-9]/g, '');

    if (! jid) {
        return null;
    }

    return jid + '@s.global.net';
}

function is_group_jid(jid) {
    return String(jid || '').includes('@g.us');
}

function is_status_jid(jid) {
    return String(jid || '') === 'status@broadcast';
}

function is_newsletter_jid(jid) {
    return String(jid || '').includes('@newsletter');
}

function is_lid_jid(jid) {
    return String(jid || '').includes('@lid');
}

function is_pn_jid(jid) {
    return String(jid || '').includes('@s.global.net');
}

function jid_to_number(jid) {
    if (! jid) {
        return null;
    }

    const value = String(jid);

    if (! is_pn_jid(value)) {
        return null;
    }

    return value.split('@')[0];
}

function get_contact_lid(contact) {
    if (contact?.lid) {
        return contact.lid;
    }

    if (is_lid_jid(contact?.id)) {
        return contact.id;
    }

    return null;
}

function get_contact_phone_number(contact) {
    if (contact?.phoneNumber) {
        return contact.phoneNumber;
    }

    return jid_to_number(contact?.id);
}

function get_contact_name(contact) {
    return contact.name ||
        contact.notify ||
        contact.verifiedName ||
        contact.pushName ||
        contact.id ||
        null;
}

function store_lid_mapping(phone, mapping) {
    ensure_runtime_store(phone);

    if (! mapping) {
        return;
    }

    const mapping_id = mapping.id || null;
    const lid = mapping.lid || mapping.lidJid || mapping.lid_jid || (is_lid_jid(mapping_id) ? mapping_id : null);
    const pn = mapping.pn || mapping.pnJid || mapping.pn_jid || mapping.jid || mapping.phoneNumber || (is_pn_jid(mapping_id) ? mapping_id : null);

    if (! lid && ! pn) {
        return;
    }

    const normalized_lid = normalize_jid(lid);
    const normalized_pn = normalize_jid(pn);

    if (normalized_lid) {
        runtime_lid_mappings[phone][normalized_lid] = {
            lid: normalized_lid,
            pn: normalized_pn
        };
    }

    if (normalized_pn) {
        runtime_lid_mappings[phone][normalized_pn] = {
            lid: normalized_lid,
            pn: normalized_pn
        };
    }
}

export function delay(ms) {
    return new Promise(function (resolve) {
        setTimeout(resolve, ms);
    });
}

export function random_delay() {
    return Math.floor(Math.random() * 20000) + 10000;
}

export async function download_url_as_buffer(url) {
    const response = await axios.get(url, {
        responseType: 'arraybuffer',
        ...axios_config
    });

    return {
        buffer: Buffer.from(response.data),
        mimetype: response.headers['content-type'] || null
    };
}

function emit_status(phone, status, extra_data = {}) {
    console.log('[global:' + phone + '] status:', status, extra_data);

    global.io?.emit('global-status-' + phone, {
        phone: phone,
        status: status,
        ...extra_data
    });
}

function emit_qr(phone, qr, code = null) {
    console.log('[global:' + phone + '] authentication event', {
        has_qr: Boolean(qr),
        has_code: Boolean(code),
        qr: qr ? '[qr-present]' : null,
        code: code || null
    });

    global.io?.emit('global-qr-' + phone, {
        phone: phone,
        qr: qr,
        code: code
    });
}

function get_message_content(message) {
    let content = message?.message || message || {};

    for (let index = 0; index < 5; index++) {
        if (content.ephemeralMessage?.message) {
            content = content.ephemeralMessage.message;

            continue;
        }

        if (content.viewOnceMessage?.message) {
            content = content.viewOnceMessage.message;

            continue;
        }

        if (content.viewOnceMessageV2?.message) {
            content = content.viewOnceMessageV2.message;

            continue;
        }

        if (content.documentWithCaptionMessage?.message) {
            content = content.documentWithCaptionMessage.message;

            continue;
        }

        break;
    }

    return content;
}

function get_message_type(message) {
    const content = get_message_content(message);

    if (content.imageMessage) {
        return 'image';
    }

    if (content.videoMessage) {
        return 'video';
    }

    if (content.documentMessage) {
        return 'document';
    }

    if (content.audioMessage) {
        return 'audio';
    }

    if (content.locationMessage) {
        return 'location';
    }

    if (content.stickerMessage) {
        return 'sticker';
    }

    return 'text';
}

function get_message_body(message) {
    const content = get_message_content(message);

    return content.conversation ||
        content.extendedTextMessage?.text ||
        content.imageMessage?.caption ||
        content.videoMessage?.caption ||
        content.documentMessage?.caption ||
        null;
}

function normalize_contact(contact) {
    if (! contact?.id) {
        return null;
    }

    const contact_id = normalize_jid(contact.id) || contact.id;
    const phone_number = get_contact_phone_number({
        ...contact,
        id: contact_id
    });
    const lid = get_contact_lid({
        ...contact,
        id: contact_id
    });

    return {
        id: contact_id,
        name: get_contact_name(contact),
        phone_number: phone_number,
        lid: lid,
        is_group: is_group_jid(contact_id),
        is_user: ! is_group_jid(contact_id) && ! is_status_jid(contact_id) && ! is_newsletter_jid(contact_id),
        raw: contact
    };
}

function normalize_chat(chat) {
    if (! chat?.id) {
        return null;
    }

    const chat_id = normalize_jid(chat.id) || chat.id;

    return {
        id: chat_id,
        name: chat.name || chat.subject || chat_id,
        type: is_group_jid(chat_id) ? 'group' : 'individual',
        unread_count: chat.unreadCount || 0,
        timestamp: chat.conversationTimestamp || chat.t || null,
        is_archived: Boolean(chat.archived),
        is_pinned: Boolean(chat.pin),
        is_muted: Boolean(chat.muteEndTime),
        last_message: null,
        raw: chat
    };
}

function normalize_message(socket, message) {
    if (! message?.key?.remoteJid || ! message?.key?.id) {
        return null;
    }

    const remote_jid = normalize_jid(message.key.remoteJid) || message.key.remoteJid;
    const remote_jid_alt = normalize_jid(message.key.remoteJidAlt) || message.key.remoteJidAlt || null;
    const participant = normalize_jid(message.key.participant) || message.key.participant || null;
    const participant_alt = normalize_jid(message.key.participantAlt) || message.key.participantAlt || null;
    const is_from_me = Boolean(message.key.fromMe);
    const timestamp = Number(message.messageTimestamp || 0);
    const socket_jid = socket.user?.id || socket.user?.jid || null;

    return {
        id: message.key.id,
        key: message.key,
        from: is_from_me ? socket_jid : (participant || remote_jid),
        to: is_from_me ? remote_jid : socket_jid,
        remote_jid: remote_jid,
        remote_jid_alt: remote_jid_alt,
        participant: participant,
        participant_alt: participant_alt,
        body: get_message_body(message),
        timestamp: timestamp,
        is_from_me: is_from_me,
        is_unread: ! is_from_me,
        is_forwarded: Boolean(message.message?.extendedTextMessage?.contextInfo?.isForwarded),
        is_status: is_status_jid(remote_jid),
        is_starred: false,
        has_media: get_message_type(message) !== 'text',
        type: get_message_type(message),
        is_sent: is_from_me,
        is_delivered: false,
        is_read: false,
        raw: message
    };
}

function store_contact(phone, contact) {
    ensure_runtime_store(phone);

    const normalized_contact = normalize_contact(contact);

    if (! normalized_contact) {
        return;
    }

    runtime_contacts[phone][normalized_contact.id] = {
        ...runtime_contacts[phone][normalized_contact.id],
        ...normalized_contact
    };
}

function store_chat(phone, chat) {
    ensure_runtime_store(phone);

    const normalized_chat = normalize_chat(chat);

    if (! normalized_chat) {
        return;
    }

    runtime_chats[phone][normalized_chat.id] = {
        ...runtime_chats[phone][normalized_chat.id],
        ...normalized_chat
    };
}

function store_message(phone, socket, message) {
    ensure_runtime_store(phone);

    const normalized_message = normalize_message(socket, message);

    if (! normalized_message) {
        return null;
    }

    const chat_id = normalized_message.remote_jid;

    if (! runtime_messages[phone][chat_id]) {
        runtime_messages[phone][chat_id] = {};
    }

    runtime_messages[phone][chat_id][normalized_message.id] = normalized_message;

    if (! runtime_chats[phone][chat_id]) {
        runtime_chats[phone][chat_id] = {
            id: chat_id,
            name: chat_id,
            type: is_group_jid(chat_id) ? 'group' : 'individual',
            unread_count: 0,
            timestamp: normalized_message.timestamp,
            is_archived: false,
            is_pinned: false,
            is_muted: false,
            last_message: normalized_message.body
        };
    }

    runtime_chats[phone][chat_id] = {
        ...runtime_chats[phone][chat_id],
        timestamp: normalized_message.timestamp,
        last_message: normalized_message.body
    };

    return normalized_message;
}

async function sync_groups_into_store(phone, socket) {
    ensure_runtime_store(phone);

    try {
        const groups = await socket.groupFetchAllParticipating();

        for (const group_jid of Object.keys(groups || {})) {
            const group = groups[group_jid];

            store_contact(phone, {
                id: group_jid,
                name: group.subject || group_jid
            });

            store_chat(phone, {
                id: group_jid,
                name: group.subject || group_jid,
                subject: group.subject || group_jid,
                conversationTimestamp: group.creation || null
            });
        }

        console.log('[global:' + phone + '] synced groups:', Object.keys(groups || {}).length);
    } catch (error) {
        console.error('[global:' + phone + '] failed to sync groups:', error.message);
    }
}

async function load_auth_state_for_socket(phone, authentication_method) {
    if (is_manual_authentication(authentication_method)) {
        console.log('[global:' + phone + '] clearing auth state before manual authentication');

        await delete_baileys_database_auth_state(phone);
    }

    return await use_baileys_database_auth_state(phone);
}

async function request_pairing_code(phone, socket, auth_state) {
    if (auth_state.state.creds.registered) {
        console.log('[global:' + phone + '] creds already registered, pairing code not needed');

        return null;
    }

    try {
        const code = await socket.requestPairingCode(phone);

        if (! clients[phone]) {
            return null;
        }

        clients[phone].qr = null;
        clients[phone].code = code;
        clients[phone].status = 'pending';
        clients[phone].manual_auth_ready_to_save = true;

        clear_authentication_retry_count(phone, 'pairing_code');

        emit_qr(phone, null, code);

        return code;
    } catch (error) {
        console.error('[global:' + phone + '] failed to request pairing code:', error.message);

        if (clients[phone]) {
            clients[phone].status = 'timed-out';
            clients[phone].last_error = error.message;
        }

        emit_status(phone, 'timed-out', {
            reason: error.message
        });

        return null;
    }
}

function reconnect_after_delay(phone, authentication_method, delay_ms) {
    setTimeout(function () {
        initializeClient(phone, authentication_method).catch(function (error) {
            console.error('[global:' + phone + '] reconnect failed:', error.message);
        });
    }, delay_ms);
}

function reconnect_manual_authentication_after_428(phone, authentication_method) {
    setTimeout(function () {
        delete_baileys_database_auth_state(phone)
            .then(function () {
                return initializeClient(phone, authentication_method);
            })
            .catch(function (error) {
                console.error('[global:' + phone + '] manual authentication retry failed:', error.message);
            });
    }, 2000);
}

function create_client_record(phone, socket, authentication_method) {
    clients[phone] = {
        socket: socket,
        qr: null,
        code: null,
        status: 'initializing',
        authentication_method: authentication_method,
        pairing_code_requested: false,
        pairing_code_timer: null,
        last_error: null,
        intentional_close: false,
        manual_auth_ready_to_save: ! is_manual_authentication(authentication_method)
    };
}

export async function initializeClient(phone_number, authentication_method = 'qr') {
    const phone = clean_phone_number(phone_number);

    if (! phone) {
        return null;
    }

    const existing_client = clients[phone];

    if (existing_client?.socket) {
        if (is_manual_authentication(authentication_method)) {
            console.log('[global:' + phone + '] replacing existing client for manual authentication');

            destroy_client(phone, 'manual_authentication_requested');
        } else {
            console.log('[global:' + phone + '] existing client found with status:', existing_client.status);

            if (existing_client.status === 'pending') {
                if (existing_client.qr) {
                    emit_qr(phone, existing_client.qr, null);
                }

                if (existing_client.code) {
                    emit_qr(phone, null, existing_client.code);
                }
            }

            return existing_client.socket;
        }
    }

    if (initializing_clients[phone]) {
        console.log('[global:' + phone + '] initialization already in progress');

        return initializing_clients[phone];
    }

    initializing_clients[phone] = initialize_socket(phone, authentication_method);

    try {
        return await initializing_clients[phone];
    } finally {
        delete initializing_clients[phone];
    }
}

async function initialize_socket(phone, authentication_method = 'qr') {
    console.log('[global:' + phone + '] initializing client using method:', authentication_method);

    ensure_runtime_store(phone);

    const auth_state = await load_auth_state_for_socket(phone, authentication_method);
    const version_data = await fetchLatestWaWebVersion();

    if (version_data.error) {
        console.error('[global:' + phone + '] failed to fetch latest WhatsApp Web version:', version_data.error);
    }

    console.log('[global:' + phone + '] WhatsApp Web version result', {
        version: version_data.version.join('.'),
        is_latest: version_data.isLatest,
        has_error: Boolean(version_data.error)
    });

    const socket_delay = 3000 + Math.floor(Math.random() * 2000);
    console.log('[global:' + phone + '] waiting before socket creation', {
        delay_ms: socket_delay
    });

    await delay(socket_delay);

    let socket = null;

    socket = makeWASocket({
        version: version_data.version,
        auth: auth_state.state,
        browser: Browsers.ubuntu('Chrome'),

        logger: pino({
            level: process.env.BAILEYS_LOG_LEVEL || 'silent'
        }),

        printQRInTerminal: false,
        markOnlineOnConnect: false,
        syncFullHistory: false,
        shouldSyncHistoryMessage: function () {
            return false;
        },

        connectTimeoutMs: 240000,
        defaultQueryTimeoutMs: 120000,
        qrTimeout: 240000,
        keepAliveIntervalMs: 30000,
        retryRequestDelayMs: 20000,
        maxMsgRetryCount: 10,

        generateHighQualityLinkPreview: true,

        transactionOpts: {
            maxCommitRetries: 20,
            delayBetweenTriesMs: 10000
        },

        getMessage: async function (key) {
            const remote_jid = normalize_jid(key?.remoteJid) || key?.remoteJid || null;
            const message_id = key?.id || null;

            if (
                remote_jid &&
                message_id &&
                runtime_messages[phone]?.[remote_jid]?.[message_id]?.raw?.message
            ) {
                return runtime_messages[phone][remote_jid][message_id].raw.message;
            }

            return {
                conversation: ''
            };
        },

        patchMessageBeforeSending: async function (message) {
            if (socket?.uploadPreKeysToServerIfRequired) {
                await socket.uploadPreKeysToServerIfRequired();
            }

            return message;
        }
    });

    create_client_record(phone, socket, authentication_method);

    socket.ev.on('creds.update', function () {
        const client = clients[phone];

        if (
            is_manual_authentication(authentication_method) &&
            ! client?.manual_auth_ready_to_save
        ) {
            console.log('[global:' + phone + '] skipping temporary creds save during manual authentication');

            return;
        }

        auth_state.save_creds()
            .then(function () {
                console.log('[global:' + phone + '] creds saved after update');
            })
            .catch(function (error) {
                console.error('[global:' + phone + '] failed to save creds:', error.message);
            });
    });

    socket.ev.on('connection.update', async function (update) {
        const connection = update.connection;
        const qr = update.qr;
        const last_disconnect = update.lastDisconnect;

        console.log('[global:' + phone + '] connection.update', {
            connection: connection || null,
            has_qr: Boolean(qr),
            authentication_method: authentication_method
        });

        if (qr && authentication_method === 'qr') {
            if (! clients[phone]) {
                return;
            }

            clients[phone].qr = qr;
            clients[phone].code = null;
            clients[phone].status = 'pending';
            clients[phone].manual_auth_ready_to_save = true;

            clear_authentication_retry_count(phone, authentication_method);

            emit_qr(phone, qr, null);

            return;
        }

        if (authentication_method === 'pairing_code' && connection === 'connecting') {
            if (! clients[phone]) {
                return;
            }

            clients[phone].status = 'pending';

            if (! clients[phone].pairing_code_timer) {
                clients[phone].pairing_code_timer = setTimeout(function () {
                    if (
                        ! clients[phone] ||
                        clients[phone].pairing_code_requested ||
                        auth_state.state.creds.registered
                    ) {
                        return;
                    }

                    clients[phone].pairing_code_requested = true;

                    request_pairing_code(phone, socket, auth_state).catch(function (error) {
                        console.error('[global:' + phone + '] delayed pairing code request failed:', error.message);
                    });
                }, 5000);
            }
        }

        if (authentication_method === 'pairing_code' && qr) {
            if (! clients[phone]) {
                return;
            }

            clients[phone].qr = null;
            clients[phone].status = 'pending';

            if (! clients[phone].pairing_code_requested) {
                clients[phone].pairing_code_requested = true;

                if (clients[phone].pairing_code_timer) {
                    clearTimeout(clients[phone].pairing_code_timer);
                    clients[phone].pairing_code_timer = null;
                }

                await request_pairing_code(phone, socket, auth_state);
            }

            return;
        }

        if (connection === 'open') {
            if (! clients[phone]) {
                return;
            }

            clients[phone].status = 'connected';
            clients[phone].qr = null;
            clients[phone].code = null;
            clients[phone].manual_auth_ready_to_save = true;

            clear_authentication_retry_count(phone);
            clear_reconnect_retry_count(phone);

            await auth_state.save_creds();

            await sync_groups_into_store(phone, socket);

            emit_status(phone, 'connected');

            return;
        }

        if (connection === 'close') {
            await handle_connection_close(phone, authentication_method, last_disconnect, socket);

            return;
        }
    });

    socket.ev.on('messaging-history.set', function (event) {
        const contacts = event.contacts || [];
        const chats = event.chats || [];
        const messages = event.messages || [];

        console.log('[global:' + phone + '] history sync', {
            contacts: contacts.length,
            chats: chats.length,
            messages: messages.length
        });

        for (const contact of contacts) {
            store_contact(phone, contact);
        }

        for (const chat of chats) {
            store_chat(phone, chat);
        }

        for (const message of messages) {
            store_message(phone, socket, message);
        }
    });

    socket.ev.on('contacts.upsert', function (contacts) {
        for (const contact of contacts || []) {
            store_contact(phone, contact);
        }
    });

    socket.ev.on('contacts.update', function (contacts) {
        for (const contact of contacts || []) {
            store_contact(phone, contact);
        }
    });

    socket.ev.on('chats.upsert', function (chats) {
        for (const chat of chats || []) {
            store_chat(phone, chat);
        }
    });

    socket.ev.on('chats.update', function (chats) {
        for (const chat of chats || []) {
            store_chat(phone, chat);
        }
    });

    socket.ev.on('messages.upsert', async function (event) {
        const messages = event.messages || [];

        for (const message of messages) {
            const normalized_message = store_message(phone, socket, message);

            if (! normalized_message) {
                continue;
            }

            global.io?.emit(
                'whatsapp_message_' + phone + '_' + normalized_message.remote_jid,
                normalized_message
            );

            global.io?.emit(
                'whatsapp_chat_update_' + phone,
                runtime_chats[phone][normalized_message.remote_jid]
            );
        }
    });

    socket.ev.on('messages.update', function (updates) {
        for (const update of updates || []) {
            global.io?.emit('whatsapp_message_update_' + phone, update);
        }
    });

    socket.ev.on('lid-mapping.update', function (event) {
        const mappings = Array.isArray(event) ? event : event?.mappings || event?.mapping || [];
        const normalized_mappings = Array.isArray(mappings) ? mappings : [mappings];

        for (const mapping of normalized_mappings) {
            store_lid_mapping(phone, mapping);
        }

        global.io?.emit('whatsapp_lid_mapping_update_' + phone, {
            phone: phone,
            mappings: normalized_mappings
        });
    });

    return socket;
}

async function handle_connection_close(phone, authentication_method, last_disconnect, socket) {
    const boom_error = new Boom(last_disconnect?.error);
    const status_code = boom_error?.output?.statusCode || null;
    const client = clients[phone] || null;

    if (client && client.socket !== socket) {
        console.log('[global:' + phone + '] stale socket close ignored');

        return;
    }

    console.log('[global:' + phone + '] connection closed', {
        reason: status_code || 'connection_closed',
        authentication_method: authentication_method,
        message: last_disconnect?.error?.message || null,
        output: last_disconnect?.error?.output || null
    });

    if (client?.pairing_code_timer) {
        clearTimeout(client.pairing_code_timer);
        client.pairing_code_timer = null;
    }

    if (client?.intentional_close) {
        console.log('[global:' + phone + '] intentional socket close ignored');

        delete clients[phone];

        return;
    }

    delete clients[phone];

    if (status_code === DisconnectReason.restartRequired || status_code === 515) {
        const next_authentication_method = 'existing';

        console.log('[global:' + phone + '] restart required after authentication, reconnecting as existing session', {
            reason: status_code,
            previous_authentication_method: authentication_method,
            next_authentication_method: next_authentication_method
        });

        emit_status(phone, 'reconnecting', {
            reason: status_code,
            authentication_method: next_authentication_method
        });

        clear_authentication_retry_count(phone);

        reconnect_after_delay(phone, next_authentication_method, 3000);

        return;
    }


    if (status_code === DisconnectReason.loggedOut || status_code === 401) {
        console.log('[global:' + phone + '] status: logged_out', {
            reason: status_code
        });

        emit_status(phone, 'logged_out', {
            reason: status_code
        });

        clear_authentication_retry_count(phone);
        clear_reconnect_retry_count(phone);

        await delete_baileys_database_auth_state(phone);

        return;
    }

    if (status_code === 428 && is_manual_authentication(authentication_method)) {
        if (should_retry_manual_authentication(phone, status_code, authentication_method)) {
            const attempt = get_authentication_retry_attempt(phone, authentication_method);

            console.log('[global:' + phone + '] status: reconnecting_after_428', {
                reason: status_code,
                attempt: attempt,
                maximum_attempts: maximum_authentication_retries
            });

            emit_status(phone, 'reconnecting', {
                reason: status_code,
                attempt: attempt,
                maximum_attempts: maximum_authentication_retries
            });

            reconnect_manual_authentication_after_428(phone, authentication_method);

            return;
        }

        console.log('[global:' + phone + '] status: disconnected_without_retry', {
            reason: status_code,
            attempts: get_authentication_retry_attempt(phone, authentication_method)
        });

        emit_status(phone, 'disconnected', {
            reason: status_code,
            retry: false
        });

        clear_authentication_retry_count(phone, authentication_method);

        return;
    }

    if (
        status_code === 428 &&
        ! is_manual_authentication(authentication_method)
    ) {
        console.log('[global:' + phone + '] 428 on existing session, reconnecting', {
            reason: status_code
        });

        emit_status(phone, 'reconnecting', {
            reason: status_code,
            authentication_method: 'existing'
        });

        if (! should_reconnect_existing_session(phone, status_code, authentication_method)) {
            emit_status(phone, 'disconnected', {
                reason: status_code,
                retry: false
            });

            return;
        }

        reconnect_after_delay(phone, 'existing', 10000);

        return;
    }

    emit_status(phone, 'disconnected', {
        reason: status_code || 'connection_closed'
    });

    if (! should_reconnect_existing_session(phone, status_code, authentication_method)) {
        return;
    }

    reconnect_after_delay(phone, authentication_method, 5000);
}

export async function getClientInstance(phone_number, authentication_method = 'existing') {
    const phone = clean_phone_number(phone_number);

    if (! phone) {
        return null;
    }

    if (clients[phone]?.socket && clients[phone]?.status === 'connected') {
        return clients[phone].socket;
    }

    return await initializeClient(phone, authentication_method);
}

export function getClientStatus(phone_number) {
    const phone = clean_phone_number(phone_number);

    if (! clients[phone]) {
        return null;
    }

    return {
        status: clients[phone].status || 'unknown',
        authentication_method: clients[phone].authentication_method || null,
        qr: clients[phone].qr || null,
        code: clients[phone].code || null,
        last_error: clients[phone].last_error || null
    };
}

export async function initializeAllClients(phone_numbers) {
    for (const phone_number of phone_numbers || []) {
        try {
            await getClientInstance(phone_number, 'existing');
        } catch (error) {
            console.error('Failed to initialize client for ' + phone_number + ': ' + error.message);
        }
    }
}

export function get_runtime_contacts(phone_number, type = 'all') {
    const phone = clean_phone_number(phone_number);

    ensure_runtime_store(phone);

    let contacts = Object.values(runtime_contacts[phone]);

    if (type === 'group') {
        contacts = contacts.filter(function (contact) {
            return contact.is_group === true;
        });
    }

    if (type === 'user') {
        contacts = contacts.filter(function (contact) {
            return contact.is_user === true;
        });
    }

    return contacts;
}

export function get_runtime_chats(phone_number) {
    const phone = clean_phone_number(phone_number);

    ensure_runtime_store(phone);

    return Object.values(runtime_chats[phone]);
}

export function get_runtime_messages(phone_number, chat_id) {
    const phone = clean_phone_number(phone_number);
    const jid = normalize_jid(chat_id) || chat_id;

    ensure_runtime_store(phone);

    if (! runtime_messages[phone][jid]) {
        return [];
    }

    return Object.values(runtime_messages[phone][jid]);
}

async function get_lid_for_pn(socket, pn_jid) {
    if (! pn_jid || ! socket?.signalRepository?.lidMapping?.getLIDForPN) {
        return null;
    }

    try {
        return await socket.signalRepository.lidMapping.getLIDForPN(pn_jid);
    } catch (error) {
        return null;
    }
}

export async function lookup_whatsapp_contacts(phone_number, numbers) {
    const phone = clean_phone_number(phone_number);
    const socket = await getClientInstance(phone, 'existing');

    if (! socket) {
        return [];
    }

    const clean_numbers = [];

    for (const number of numbers || []) {
        const clean_number = clean_phone_number(number);

        if (clean_number) {
            clean_numbers.push(clean_number);
        }
    }

    if (! clean_numbers.length) {
        return [];
    }

    const results = await socket.onWhatsApp(...clean_numbers);
    const normalized_results = [];

    for (const result of results || []) {
        const pn_jid = normalize_jid(result.jid || result.jidPn || result.phoneNumber || null);
        const lid = result.lid || (await get_lid_for_pn(socket, pn_jid));
        const normalized_lid = normalize_jid(lid);

        store_lid_mapping(phone, {
            lid: normalized_lid,
            pn: pn_jid
        });

        normalized_results.push({
            id: normalized_lid || pn_jid || null,
            pn: pn_jid || null,
            lid: normalized_lid || null,
            number: jid_to_number(pn_jid),
            exists: Boolean(result.exists),
            is_group: false,
            is_user: true,
            name: normalized_lid || pn_jid || null,
            raw: result
        });
    }

    return normalized_results;
}
