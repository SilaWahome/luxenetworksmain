import {
    BufferJSON,
    initAuthCreds,
    makeCacheableSignalKeyStore,
    proto
} from 'baileys';

import pino from 'pino';

import {
    get_laravel_http_client
} from './LaravelHttpClient.js';

function clean_phone_number(value) {
    return String(value || '').replace(/[^0-9]/g, '');
}

function serialize_value(value) {
    if (value === undefined || value === null) {
        return null;
    }

    return JSON.parse(
        JSON.stringify(value, BufferJSON.replacer)
    );
}

function parse_possible_json_string(value) {
    if (typeof value !== 'string') {
        return value;
    }

    try {
        return JSON.parse(value);
    } catch (error) {
        return value;
    }
}

function deserialize_value(value) {
    if (value === undefined || value === null || value === false || value === '') {
        return null;
    }

    const parsed_value = parse_possible_json_string(value);

    return JSON.parse(
        JSON.stringify(parsed_value),
        BufferJSON.reviver
    );
}

function hydrate_auth_value(type, value) {
    if (! value) {
        return null;
    }

    if (type === 'app-state-sync-key') {
        return proto.Message.AppStateSyncKeyData.create(value);
    }

    return value;
}

async function get_creds(phone) {
    const http_client = get_laravel_http_client();

    const response = await http_client.post('/baileys-auth/creds/get', {
        phone: phone
    });

    if (! response.data?.success) {
        throw new Error('Laravel returned an unsuccessful creds get response.');
    }

    return deserialize_value(response.data.value);
}

async function set_creds(phone, creds) {
    const http_client = get_laravel_http_client();

    await http_client.post('/baileys-auth/creds/set', {
        phone: phone,
        value: serialize_value(creds)
    });
}

async function get_keys(phone, type, ids) {
    const http_client = get_laravel_http_client();

    const response = await http_client.post('/baileys-auth/get', {
        phone: phone,
        type: type,
        auth_keys: ids
    });

    if (! response.data?.success) {
        throw new Error('Laravel returned an unsuccessful key get response.');
    }

    const values = response.data.values || {};
    const result = {};

    for (const id of ids) {
        const value = deserialize_value(values[id]);

        result[id] = hydrate_auth_value(type, value);
    }

    return result;
}

async function set_keys(phone, data) {
    const http_client = get_laravel_http_client();
    const serialized_data = {};

    for (const type of Object.keys(data || {})) {
        serialized_data[type] = {};

        for (const id of Object.keys(data[type] || {})) {
            const value = data[type][id];

            serialized_data[type][id] = value
                ? serialize_value(value)
                : null;
        }
    }

    await http_client.post('/baileys-auth/set', {
        phone: phone,
        data: serialized_data
    });
}

export async function use_baileys_database_auth_state(phone_number) {
    const phone = clean_phone_number(phone_number);

    console.log('[auth:' + phone + '] loading auth state from Laravel');

    const saved_creds = await get_creds(phone);
    const creds = saved_creds || initAuthCreds();

    const keys = {
        get: async function (type, ids) {
            return await get_keys(phone, type, ids);
        },

        set: async function (data) {
            await set_keys(phone, data);
        }
    };

    return {
        state: {
            creds: creds,
            keys: makeCacheableSignalKeyStore(
                keys,
                pino({
                    level: process.env.BAILEYS_LOG_LEVEL || 'silent'
                })
            )
        },

        save_creds: async function () {
            console.log('[auth:' + phone + '] saving creds to Laravel');

            await set_creds(phone, creds);
        }
    };
}

export async function delete_baileys_database_auth_state(phone_number) {
    const phone = clean_phone_number(phone_number);
    const http_client = get_laravel_http_client();

    console.log('[auth:' + phone + '] deleting auth state from Laravel');

    await http_client.delete('/baileys-auth/session', {
        data: {
            phone: phone
        }
    });
}
