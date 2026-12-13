import express from 'express';
import axios from 'axios';

import {
    clients,
    delay,
    download_url_as_buffer,
    getClientInstance,
    getClientStatus,
    get_runtime_chats,
    get_runtime_contacts,
    get_runtime_messages,
    initializeClient,
    lookup_whatsapp_contacts,
    normalize_jid,
    random_delay
} from '../services/WhatsAppService.js';

import {
    delete_baileys_database_auth_state
} from '../services/BaileysDatabaseAuthState.js';

const router = express.Router();

function clean_phone_number(value) {
    return String(value || '').replace(/[^0-9]/g, '');
}

function get_safe_array(value) {
    if (Array.isArray(value)) {
        return value;
    }

    return [];
}

function get_socket_user_jid(socket) {
    return socket?.user?.id || socket?.user?.jid || null;
}

function parse_positive_integer(value, fallback) {
    const parsed_value = parseInt(value, 10);

    if (Number.isNaN(parsed_value) || parsed_value < 1) {
        return fallback;
    }

    return parsed_value;
}


async function wait_for_authentication_payload(phone, authentication_method, timeout_ms = 15000) {
    const started_at = Date.now();

    while ((Date.now() - started_at) < timeout_ms) {
        const status = getClientStatus(phone);

        if (! status) {
            await delay(250);

            continue;
        }

        if (status.status === 'connected' || status.status === 'logged_out' || status.status === 'timed-out') {
            return status;
        }

        if (authentication_method === 'pairing_code' && status.code) {
            return status;
        }

        if (authentication_method === 'qr' && status.qr) {
            return status;
        }

        await delay(250);
    }

    return getClientStatus(phone);
}

function build_page_url(base_path, query_data) {
    const search_params = new URLSearchParams();

    for (const key of Object.keys(query_data)) {
        if (query_data[key] !== null && query_data[key] !== undefined) {
            search_params.set(key, query_data[key]);
        }
    }

    return base_path + '?' + search_params.toString();
}

async function get_profile_picture_url(socket, jid) {
    try {
        return await socket.profilePictureUrl(jid, 'image');
    } catch (error) {
        return null;
    }
}

function normalize_read_message_key(jid, item) {
    if (! item) {
        return null;
    }

    if (typeof item === 'string') {
        return {
            remoteJid: jid,
            id: item,
            fromMe: false
        };
    }

    const message_id = item.id || item.message_id;

    if (! message_id) {
        return null;
    }

    return {
        remoteJid: item.remoteJid || item.remote_jid || jid,
        id: message_id,
        fromMe: Boolean(item.fromMe || item.from_me)
    };
}

async function send_message_and_build_payload(socket, to, message, mentions = [], media = {}, message_id_to_reply_to = null) {
    const jid = normalize_jid(to);
    const sent_messages = [];
    let message_used_as_caption = false;

    const normalized_mentions = get_safe_array(mentions)
        .map(function (mention) {
            return normalize_jid(mention);
        })
        .filter(function (mention) {
            return mention !== null;
        });

    if (message_id_to_reply_to) {
        console.warn('[send] reply was requested, but only stored Baileys message keys can be used for reliable replies.');
    }

    if (media?.images?.length) {
        for (const item of media.images) {
            const file = await download_url_as_buffer(item.url);

            let caption = item.caption || '';

            if (! caption && ! message_used_as_caption) {
                caption = message;
                message_used_as_caption = true;
            }

            const sent_message = await socket.sendMessage(jid, {
                image: file.buffer,
                mimetype: item.mimetype || file.mimetype || 'image/png',
                caption: caption,
                mentions: normalized_mentions
            });

            sent_messages.push(sent_message);
        }
    }

    if (media?.documents?.length) {
        for (const item of media.documents) {
            const file = await download_url_as_buffer(item.url);

            let caption = item.caption || '';

            if (! caption && ! message_used_as_caption) {
                caption = message;
                message_used_as_caption = true;
            }

            const sent_message = await socket.sendMessage(jid, {
                document: file.buffer,
                mimetype: item.mimetype || file.mimetype || 'application/pdf',
                fileName: item.filename || 'document.pdf',
                caption: caption,
                mentions: normalized_mentions
            });

            sent_messages.push(sent_message);
        }
    }

    if (media?.videos?.length) {
        for (const item of media.videos) {
            const file = await download_url_as_buffer(item.url);

            let caption = item.caption || '';

            if (! caption && ! message_used_as_caption) {
                caption = message;
                message_used_as_caption = true;
            }

            const sent_message = await socket.sendMessage(jid, {
                video: file.buffer,
                mimetype: item.mimetype || file.mimetype || 'video/mp4',
                fileName: item.filename || 'video.mp4',
                caption: caption,
                mentions: normalized_mentions
            });

            sent_messages.push(sent_message);
        }
    }

    if (media?.locations?.length) {
        for (const item of media.locations) {
            const sent_message = await socket.sendMessage(jid, {
                location: {
                    degreesLatitude: Number(item.latitude),
                    degreesLongitude: Number(item.longitude),
                    name: item.name || '',
                    address: item.address || ''
                }
            });

            sent_messages.push(sent_message);
        }
    }

    if (! message_used_as_caption && message) {
        const sent_message = await socket.sendMessage(jid, {
            text: message,
            mentions: normalized_mentions
        });

        sent_messages.push(sent_message);
    }

    const first_message = sent_messages[0];

    if (! first_message) {
        return null;
    }

    return {
        from: get_socket_user_jid(socket),
        to: jid,
        message: message,
        message_id: first_message.key?.id || null,
        from_me: true,
        timestamp: Math.floor(Date.now() / 1000),
        direction: 'outbound',
        media_count: sent_messages.length,
        raw_payload: first_message
    };
}

router.post('/send', async function (req, res) {
    const {
        from,
        to,
        message,
        mentions = [],
        media = {},
        message_id_to_reply_to = null,
        log_id = null,
        connection_name = null,
        webhook_url = null
    } = req.body;

    if (! from || ! to || ! message) {
        return res.status(400).json({
            success: false,
            message: 'Missing required fields.'
        });
    }

    try {
        const socket = await getClientInstance(from);

        if (! socket) {
            return res.status(404).json({
                success: false,
                message: 'Client not initialized.'
            });
        }

        const jid = normalize_jid(to);

        await socket.sendPresenceUpdate('available');
        await delay(random_delay());

        await socket.sendPresenceUpdate('composing', jid);
        await delay(25000);

        const confirming_duration = random_delay();

        await delay(confirming_duration);

        const payload = await send_message_and_build_payload(
            socket,
            to,
            message,
            mentions,
            media,
            message_id_to_reply_to
        );

        await socket.sendPresenceUpdate('paused', jid);
        await delay(random_delay());

        await socket.sendPresenceUpdate('unavailable');

        if (payload && webhook_url) {
            await axios.post(webhook_url, {
                log_id: log_id,
                connection_name: connection_name,
                message_id: payload.message_id,
                status: 'sent',
                raw: payload
            }, {
                headers: {
                    'Content-Type': 'application/json'
                }
            });

            return res.status(200).json({
                success: true,
                message_id: payload.message_id
            });
        }

        return res.status(200).json(payload);

    } catch (error) {
        console.error('[send] error:', error.message);

        return res.status(500).json({
            success: false,
            error: error.message
        });
    }
});

router.post('/chats/seen', async function (req, res) {
    const {
        phone,
        id,
        message_keys = []
    } = req.body;

    if (! phone) {
        return res.status(400).json({
            success: false,
            message: 'Phone is required.'
        });
    }

    if (! id) {
        return res.status(400).json({
            success: false,
            message: 'Chat ID is required.'
        });
    }

    try {
        const socket = await getClientInstance(phone);

        if (! socket) {
            return res.status(404).json({
                success: false,
                message: 'Client not found.'
            });
        }

        const jid = normalize_jid(id);

        await socket.sendPresenceUpdate('available');

        const read_keys = get_safe_array(message_keys)
            .map(function (item) {
                return normalize_read_message_key(jid, item);
            })
            .filter(function (item) {
                return item !== null;
            });

        if (read_keys.length) {
            await socket.readMessages(read_keys);
        }

        await delay(random_delay());
        await socket.sendPresenceUpdate('unavailable');

        return res.status(200).json({
            success: true,
            message: read_keys.length ? 'Chat messages marked as seen.' : 'Seen request accepted. No message keys were provided.'
        });

    } catch (error) {
        console.error('[chats/seen] error:', error.message);

        return res.status(500).json({
            success: false,
            message: 'Failed to mark chat as seen.',
            error: error.message
        });
    }
});

router.post('/generate-qr', async function (req, res) {
    const {
        phone,
        authentication_method = 'qr',
        reset_session = false,
        force_reset = false
    } = req.body;

    const clean_phone = clean_phone_number(phone);

    console.log('[generate-qr] requested', {
        phone: clean_phone,
        authentication_method: authentication_method,
        reset_session: reset_session,
        force_reset: force_reset
    });

    if (! clean_phone) {
        return res.status(400).json({
            success: false,
            message: 'Phone number is required.'
        });
    }

    if (! ['qr', 'pairing_code'].includes(authentication_method)) {
        return res.status(422).json({
            success: false,
            message: 'Invalid authentication method.'
        });
    }

    try {
        const existing_status = getClientStatus(clean_phone);

        if (existing_status && force_reset !== true) {
            if (existing_status.status === 'connected') {
                return res.status(200).json({
                    success: true,
                    message: 'WhatsApp session is already connected.',
                    phone: clean_phone,
                    authentication_method: existing_status.authentication_method || authentication_method,
                    status: existing_status.status,
                    qr: null,
                    code: null,
                    last_error: existing_status.last_error || null
                });
            }

            if (existing_status.status === 'initializing' || existing_status.status === 'pending') {
                const authentication_payload = await wait_for_authentication_payload(clean_phone, existing_status.authentication_method || authentication_method);

                return res.status(200).json({
                    success: true,
                    message: 'Authentication request is already active.',
                    phone: clean_phone,
                    authentication_method: authentication_payload?.authentication_method || existing_status.authentication_method || authentication_method,
                    status: authentication_payload?.status || existing_status.status || 'pending',
                    qr: authentication_payload?.qr || existing_status.qr || null,
                    code: authentication_payload?.code || existing_status.code || null,
                    last_error: authentication_payload?.last_error || existing_status.last_error || null
                });
            }
        }

        if (reset_session === true || force_reset === true) {
            if (clients[clean_phone]?.socket) {
                try {
                    await clients[clean_phone].socket.logout();
                } catch (error) {
                    console.warn('[generate-qr] existing socket logout failed:', error.message);
                }
            }

            delete clients[clean_phone];

            await delete_baileys_database_auth_state(clean_phone);
        }

        await initializeClient(clean_phone, authentication_method);

        const authentication_payload = await wait_for_authentication_payload(clean_phone, authentication_method);

        return res.status(200).json({
            success: true,
            message: 'Authentication request started.',
            phone: clean_phone,
            authentication_method: authentication_method,
            status: authentication_payload?.status || 'pending',
            qr: authentication_payload?.qr || null,
            code: authentication_payload?.code || null,
            last_error: authentication_payload?.last_error || null
        });

    } catch (error) {
        console.error('[generate-qr] error:', error.message);

        return res.status(500).json({
            success: false,
            message: 'Failed to initialize WhatsApp client.',
            error: error.message
        });
    }
});

router.get('/session-status', function (req, res) {
    const { phone } = req.query;

    if (! phone) {
        return res.status(400).json({
            success: false,
            message: 'Phone number is required.'
        });
    }

    const status = getClientStatus(phone);

    if (! status) {
        return res.status(404).json({
            success: false,
            message: 'Session not found.'
        });
    }

    return res.status(200).json(status);
});

router.delete('/session/:phone', async function (req, res) {
    const phone = String(req.params.phone || '').replace(/[^0-9]/g, '');

    if (! phone) {
        return res.status(400).json({
            success: false,
            message: 'Phone number is required.'
        });
    }

    try {
        if (clients[phone]?.socket) {
            await clients[phone].socket.logout();
        }

        delete clients[phone];

        await delete_baileys_database_auth_state(phone);

        return res.status(200).json({
            success: true,
            message: 'Session deleted.'
        });

    } catch (error) {
        delete clients[phone];

        await delete_baileys_database_auth_state(phone);

        return res.status(200).json({
            success: true,
            message: 'Local session deleted.',
            warning: error.message
        });
    }
});

router.get('/contacts', async function (req, res) {
    const {
        phone,
        type = 'all'
    } = req.query;

    if (! phone) {
        return res.status(400).json({
            success: false,
            message: 'Phone number is required.'
        });
    }

    try {
        const socket = await getClientInstance(phone);

        if (! socket) {
            return res.status(404).json({
                success: false,
                message: 'Session not found.'
            });
        }

        const contacts = get_runtime_contacts(phone, type);

        return res.status(200).json({
            timestamp: new Date().toISOString(),
            total: contacts.length,
            contacts: contacts
        });

    } catch (error) {
        return res.status(500).json({
            success: false,
            message: 'Error fetching contacts.',
            details: error.message
        });
    }
});

router.post('/contacts/lookup', async function (req, res) {
    const {
        phone,
        numbers = []
    } = req.body;

    if (! phone) {
        return res.status(400).json({
            success: false,
            message: 'Phone number is required.'
        });
    }

    try {
        const contacts = await lookup_whatsapp_contacts(phone, numbers);

        return res.status(200).json({
            success: true,
            total: contacts.length,
            contacts: contacts
        });
    } catch (error) {
        return res.status(500).json({
            success: false,
            message: 'Error looking up contacts.',
            details: error.message
        });
    }
});

router.get('/chats', async function (req, res) {
    const {
        phone,
        page = 1,
        limit = 10,
        message_page = 1,
        message_limit = 10,
        archived = false,
        muted = false,
        unread = false,
        search = ''
    } = req.query;

    if (! phone) {
        return res.status(400).json({
            success: false,
            message: 'Phone number is required.'
        });
    }

    try {
        const socket = await getClientInstance(phone);

        if (! socket) {
            return res.status(404).json({
                success: false,
                message: 'Session not found.'
            });
        }

        const current_page = parse_positive_integer(page, 1);
        const per_page = parse_positive_integer(limit, 10);
        const current_message_page = parse_positive_integer(message_page, 1);
        const messages_per_page = parse_positive_integer(message_limit, 10);

        let chats = get_runtime_chats(phone);

        if (search) {
            const lower_search = String(search).toLowerCase();

            chats = chats.filter(function (chat) {
                return String(chat.name || '').toLowerCase().includes(lower_search) ||
                    String(chat.id || '').toLowerCase().includes(lower_search);
            });
        }

        if (unread === 'true') {
            chats = chats.filter(function (chat) {
                return Number(chat.unread_count || 0) > 0;
            });
        }

        if (archived === 'true') {
            chats = chats.filter(function (chat) {
                return chat.is_archived === true;
            });
        }

        if (muted === 'true') {
            chats = chats.filter(function (chat) {
                return chat.is_muted === true;
            });
        }

        chats = chats.sort(function (first_chat, second_chat) {
            return Number(second_chat.timestamp || 0) - Number(first_chat.timestamp || 0);
        });

        const offset = (current_page - 1) * per_page;
        const paginated_chats = chats.slice(offset, offset + per_page);
        const formatted_chats = [];

        for (const chat of paginated_chats) {
            let messages = get_runtime_messages(phone, chat.id);

            messages = messages.sort(function (first_message, second_message) {
                return Number(second_message.timestamp || 0) - Number(first_message.timestamp || 0);
            });

            const message_offset = (current_message_page - 1) * messages_per_page;
            const paginated_messages = messages.slice(message_offset, message_offset + messages_per_page);

            formatted_chats.push({
                id: chat.id,
                name: chat.name,
                type: chat.type,
                unread_count: chat.unread_count || 0,
                last_message: chat.last_message || null,
                is_archived: Boolean(chat.is_archived),
                is_pinned: Boolean(chat.is_pinned),
                is_muted: Boolean(chat.is_muted),
                timestamp: chat.timestamp || null,
                profile_picture_url: await get_profile_picture_url(socket, chat.id),
                messages: paginated_messages
            });
        }

        const total_pages = Math.ceil(chats.length / per_page);

        const base_query = {
            phone: phone,
            page: current_page,
            limit: per_page,
            message_page: current_message_page,
            message_limit: messages_per_page,
            archived: archived,
            muted: muted,
            unread: unread,
            search: search
        };

        const next_query = {
            ...base_query,
            page: current_page + 1
        };

        const previous_query = {
            ...base_query,
            page: current_page - 1
        };

        return res.status(200).json({
            timestamp: new Date().toISOString(),
            meta: {
                current_page: current_page,
                per_page: per_page,
                total_chats: chats.length,
                total_pages: total_pages
            },
            links: {
                self: build_page_url('/chats', base_query),
                next: current_page < total_pages ? build_page_url('/chats', next_query) : null,
                prev: current_page > 1 ? build_page_url('/chats', previous_query) : null
            },
            data: formatted_chats
        });

    } catch (error) {
        return res.status(500).json({
            success: false,
            message: 'Error fetching chats.',
            details: error.message
        });
    }
});

router.get('/ping', function (req, res) {
    return res.status(200).json({
        message: 'pong'
    });
});

export default router;
