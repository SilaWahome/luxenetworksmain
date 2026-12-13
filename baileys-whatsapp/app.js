import express from 'express';
import dotenv from 'dotenv';
import http from 'node:http';
import https from 'node:https';
import fs from 'node:fs';
import path from 'node:path';
import cors from 'cors';
import { Server } from 'socket.io';

import whatsapp_routes from './routes/WhatsAppRoutes.js';

import {
    initializeAllClients
} from './services/WhatsAppService.js';

import {
    get_public_laravel_http_client,
    get_laravel_whatsapp_api_url
} from './services/LaravelHttpClient.js';

dotenv.config();

const app = express();
const port = process.env.PORT || 5000;
const ip = process.env.IP || '0.0.0.0';

function is_ssl_enabled() {
    return String(process.env.SSL_ENABLED || 'true') === 'true';
}

function get_ssl_options() {
    const key_path = process.env.SSL_KEY_PATH || 'crt/backend.global.services.thesmartdms.com.key';
    const cert_path = process.env.SSL_CERT_PATH || 'crt/backend.global.services.thesmartdms.com.cert';

    const resolved_key_path = path.resolve(process.cwd(), key_path);
    const resolved_cert_path = path.resolve(process.cwd(), cert_path);

    if (! fs.existsSync(resolved_key_path)) {
        throw new Error('SSL key not found: ' + resolved_key_path);
    }

    if (! fs.existsSync(resolved_cert_path)) {
        throw new Error('SSL certificate not found: ' + resolved_cert_path);
    }

    return {
        key: fs.readFileSync(resolved_key_path),
        cert: fs.readFileSync(resolved_cert_path)
    };
}

function normalize_origin(origin) {
    return String(origin || '').replace(/\/+$/, '');
}

function is_origin_allowed(origin) {
    if (! origin) {
        return true;
    }

    const normalized_origin = normalize_origin(origin);

    const configured_origins = String(process.env.CORS_ALLOWED_ORIGINS || '')
        .split(',')
        .map(function (item) {
            return normalize_origin(item.trim());
        })
        .filter(function (item) {
            return item.length > 0;
        });

    if (configured_origins.length) {
        return configured_origins.includes(normalized_origin);
    }

    return /^https?:\/\/([a-z0-9-]+\.)*thesmartdms\.com(:\d+)?$/i.test(normalized_origin) ||
        /^https?:\/\/65\.109\.51\.115(:\d+)?$/i.test(normalized_origin) ||
        /^https?:\/\/161\.97\.147\.58(:\d+)?$/i.test(normalized_origin) ||
        /^https?:\/\/localhost(:\d+)?$/i.test(normalized_origin) ||
        /^https?:\/\/127\.0\.0\.1(:\d+)?$/i.test(normalized_origin) ||
        /^https?:\/\/([a-z0-9-]+\.)*dms\.ga(:\d+)?$/i.test(normalized_origin);
}

app.use(cors({
    origin: function (origin, callback) {
        if (is_origin_allowed(origin)) {
            callback(null, true);

            return;
        }

        console.warn('[cors] blocked origin:', origin);

        callback(new Error('Not allowed by CORS'));
    },
    credentials: true
}));

app.use(express.json({
    limit: '50mb'
}));

app.use(express.urlencoded({
    extended: true,
    limit: '50mb'
}));

app.use(function (req, res, next) {
    console.log('[http]', req.method, req.originalUrl);

    next();
});

app.get('/', function (req, res) {
    return res.status(200).json({
        success: true,
        message: 'Smart DMS WhatsApp service is running.',
        ssl: is_ssl_enabled()
    });
});

app.use('/api/global', whatsapp_routes);

const server = is_ssl_enabled()
    ? https.createServer(get_ssl_options(), app)
    : http.createServer(app);

const io = new Server(server, {
    path: '/socket.io',
    cors: {
        origin: function (origin, callback) {
            if (is_origin_allowed(origin)) {
                callback(null, true);

                return;
            }

            console.warn('[socket:cors] blocked origin:', origin);

            callback(new Error('Not allowed by CORS'));
        },
        credentials: true
    },
    transports: [
        'websocket',
        'polling'
    ]
});

global.io = io;

io.on('connection', function (socket) {
   // console.log('[socket] connected:', socket.id, 'origin:', socket.handshake.headers.origin);

    socket.emit('socket-ready', {
        success: true,
        socket_id: socket.id
    });

    socket.on('disconnect', function (reason) {
     //   console.log('[socket] disconnected:', socket.id, reason);
    });

    socket.on('error', function (error) {
        console.error('[socket] error:', error.message);
    });
});

async function fetch_active_phone_numbers() {
    const phone_numbers = [];

    try {
        const http_client = get_public_laravel_http_client();
        const response = await http_client.get('/sessions?get-all=true');

        const sessions = response.data?.sessions || [];

        for (const session of sessions) {
            if (session.phone) {
                phone_numbers.push(String(session.phone).replace(/[^0-9]/g, ''));
            }
        }

        console.log('[startup] active sessions from Laravel:', phone_numbers.length);
    } catch (error) {
        console.error('[startup] failed to fetch sessions from Laravel:', error.message);
    }

    return phone_numbers;
}

async function initialize_existing_sessions() {
    const phone_numbers = await fetch_active_phone_numbers();

    await initializeAllClients(phone_numbers);
}

server.listen(port, ip, async function () {
    const protocol = is_ssl_enabled() ? 'https' : 'http';

    console.log('WhatsApp API server running on ' + protocol + '://' + ip + ':' + port);
    console.log('Laravel WhatsApp API:', get_laravel_whatsapp_api_url());

    await initialize_existing_sessions();

    setInterval(function () {
        initialize_existing_sessions().catch(function (error) {
            console.error('[startup] scheduled session initialization failed:', error.message);
        });
    }, 1800000);
});
