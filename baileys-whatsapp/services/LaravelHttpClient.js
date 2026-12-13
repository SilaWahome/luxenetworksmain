import axios from 'axios';
import https from 'https';

const https_agent = new https.Agent({
    rejectUnauthorized: false
});

export function get_laravel_whatsapp_api_url() {
    const url = process.env.LARAVEL_WHATSAPP_API_URL || process.env.API_URL;

    if (! url) {
        throw new Error('LARAVEL_WHATSAPP_API_URL is missing. Example: https://your-domain.com/api/whatsapp');
    }

    return String(url).replace(/\/+$/, '');
}

export function get_whatsapp_auth_secret() {
    const secret = process.env.WHATSAPP_BAILEYS_AUTH_SECRET;

    if (! secret) {
        throw new Error('WHATSAPP_BAILEYS_AUTH_SECRET is missing.');
    }

    return secret;
}

export function get_laravel_http_client() {
    return axios.create({
        baseURL: get_laravel_whatsapp_api_url(),
        httpsAgent: https_agent,
        timeout: 60000,
        headers: {
            'Content-Type': 'application/json',
            'X-WhatsApp-Auth-Secret': get_whatsapp_auth_secret()
        }
    });
}

export function get_public_laravel_http_client() {
    return axios.create({
        baseURL: get_laravel_whatsapp_api_url(),
        httpsAgent: https_agent,
        timeout: 60000,
        headers: {
            'Content-Type': 'application/json'
        }
    });
}
