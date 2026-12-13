/**
 * Luxenetworks Multi-Session Baileys WhatsApp Service Gateway
 * Supports 2 independent concurrent WhatsApp sessions on one server:
 * - session1: Primary Website (Luxenet) -> auth_session/
 * - session2: Secondary Website         -> auth_session_site2/
 *
 * Handles:
 * - Multi-device WhatsApp Web connection (QR code SVG or 8-digit Pairing Code)
 * - Country detection & Laravel webhook forwarding per session
 * - Express REST API for Laravel & multi-site integration
 */

const {
    default: makeWASocket,
    useMultiFileAuthState,
    DisconnectReason,
    fetchLatestBaileysVersion,
    delay
} = require('@whiskeysockets/baileys');
const pino = require('pino');
const express = require('express');
const axios = require('axios');
const qrcode = require('qrcode-terminal');
const QRCodeMatrix = require('qrcode-terminal/vendor/QRCode');
const QRErrorCorrectLevel = require('qrcode-terminal/vendor/QRCode/QRErrorCorrectLevel');
const fs = require('fs');
const path = require('path');
const { execFile } = require('child_process');
require('dotenv').config({ path: path.join(__dirname, '.env') });

const PORT = process.env.PORT || 3001;
const LARAVEL_API_URL = process.env.LARAVEL_API_URL || 'http://localhost/luxenet/public/api/whatsapp/incoming';
const LARAVEL_API_URL_2 = process.env.LARAVEL_API_URL_2 || '';
const PAIRING_NUMBER = process.env.PAIRING_NUMBER || '';

const SESSIONS_CONFIG = {
    session1: {
        id: 'session1',
        name: process.env.WA_SESSION_1_NAME || 'Website 1 (Luxenet)',
        sessionDir: path.join(__dirname, 'auth_session'),
        webhookUrl: LARAVEL_API_URL,
        usePhpCliFallback: true,
        pairingNumber: PAIRING_NUMBER,
    },
    session2: {
        id: 'session2',
        name: process.env.WA_SESSION_2_NAME || 'Website 2',
        sessionDir: path.join(__dirname, 'auth_session_site2'),
        webhookUrl: LARAVEL_API_URL_2,
        usePhpCliFallback: false,
        pairingNumber: process.env.PAIRING_NUMBER_2 || '',
    },
};

const sessions = new Map();

function createSessionState(cfg) {
    return {
        id: cfg.id,
        name: cfg.name,
        sessionDir: cfg.sessionDir,
        webhookUrl: cfg.webhookUrl,
        usePhpCliFallback: cfg.usePhpCliFallback,
        pairingNumber: cfg.pairingNumber,
        sock: null,
        isConnected: false,
        connectionState: 'initializing',
        qrCodeString: null,
        qrCodeDataUrl: null,
        qrGeneratedAt: null,
        connectedAt: null,
        lastDisconnectReason: null,
        reconnectTimer: null,
        isStarting: false,
        jidMap: new Map(),
    };
}

for (const cfg of Object.values(SESSIONS_CONFIG)) {
    sessions.set(cfg.id, createSessionState(cfg));
}

/**
 * Render a QR string into a crisp SVG data URI without extra npm dependencies.
 */
function generateQrDataUrl(text) {
    if (!text) return null;
    try {
        const qr = new QRCodeMatrix(-1, QRErrorCorrectLevel.L);
        qr.addData(text);
        qr.make();

        const count = qr.getModuleCount();
        const margin = 4;
        const size = count + margin * 2;
        let pathData = '';

        for (let row = 0; row < count; row++) {
            for (let col = 0; col < count; col++) {
                if (qr.isDark(row, col)) {
                    pathData += `M${col + margin},${row + margin}h1v1h-1z`;
                }
            }
        }

        const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${size} ${size}" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="#ffffff"/><path d="${pathData}" fill="#111827"/></svg>`;
        return 'data:image/svg+xml;base64,' + Buffer.from(svg, 'utf8').toString('base64');
    } catch (err) {
        console.error('[Baileys] Failed to render QR SVG:', err.message);
        return null;
    }
}

function getConnectedPhone(s) {
    if (!s?.sock?.user?.id) return null;
    return s.sock.user.id.split(':')[0].split('@')[0].replace(/[^0-9]/g, '') || null;
}

function clearReconnectTimer(s) {
    if (s.reconnectTimer) {
        clearTimeout(s.reconnectTimer);
        s.reconnectTimer = null;
    }
}

function serializeSession(s, includeQr = true) {
    const base = {
        id: s.id,
        name: s.name,
        online: s.isConnected,
        state: s.connectionState,
        user: s.sock?.user || null,
        phone: getConnectedPhone(s),
        qrAvailable: Boolean(s.qrCodeString),
        qrGeneratedAt: s.qrGeneratedAt,
        connectedAt: s.connectedAt,
        lastDisconnectReason: s.lastDisconnectReason,
        webhookUrl: s.webhookUrl || null,
        port: PORT,
    };
    if (includeQr) {
        base.qr = s.qrCodeString;
        base.qrDataUrl = s.qrCodeDataUrl;
    }
    return base;
}

function resolveSession(req) {
    const requested = String(req.query?.session || req.body?.session || 'session1').trim();
    return sessions.get(requested) || sessions.get('session1');
}

// Initialize Express App for Laravel REST Communication
const app = express();
app.use(express.json());

// -------------------------------------------------------------
// WhatsApp Baileys Initialization (Per Session)
// -------------------------------------------------------------
async function startWhatsAppSession(sessionId) {
    const s = sessions.get(sessionId);
    if (!s || s.isStarting) return;
    s.isStarting = true;
    clearReconnectTimer(s);

    try {
        s.connectionState = 'connecting';
        if (!fs.existsSync(s.sessionDir)) {
            fs.mkdirSync(s.sessionDir, { recursive: true });
        }

        const { state, saveCreds } = await useMultiFileAuthState(s.sessionDir);
        const { version, isLatest } = await fetchLatestBaileysVersion();
        console.log(`[Baileys:${s.id}] Starting "${s.name}" v${version.join('.')} (Latest: ${isLatest})`);

        s.sock = makeWASocket({
            version,
            logger: pino({ level: 'silent' }),
            printQRInTerminal: false,
            auth: state,
            browser: [`Luxenet ${s.id === 'session1' ? 'Engine' : 'Site2'}`, 'Chrome', '1.0.0'],
            syncFullHistory: false,
            generateHighQualityLinkPreview: true,
        });

        // Optional env-configured Phone Pairing Code
        if (s.pairingNumber && !s.sock.authState.creds.registered) {
            setTimeout(async () => {
                try {
                    const code = await s.sock.requestPairingCode(s.pairingNumber.replace(/[^0-9]/g, ''));
                    console.log(`[Baileys:${s.id}] PAIRING CODE: ${code}`);
                } catch (err) {
                    console.error(`[Baileys:${s.id}] Pairing code error:`, err.message);
                }
            }, 3000);
        }

        s.sock.ev.on('creds.update', saveCreds);

        s.sock.ev.on('connection.update', async (update) => {
            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                s.isConnected = false;
                s.connectionState = 'qr_ready';
                s.qrCodeString = qr;
                s.qrCodeDataUrl = generateQrDataUrl(qr);
                s.qrGeneratedAt = new Date().toISOString();
                console.log(`\n[Baileys:${s.id}] QR ready for "${s.name}" — scan from Admin > WhatsApp Connect:`);
                if (s.id === 'session1') {
                    qrcode.generate(qr, { small: true });
                }
            }

            if (connection === 'close') {
                s.isConnected = false;
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                s.lastDisconnectReason = statusCode || 'unknown';
                const shouldReconnect = statusCode !== DisconnectReason.loggedOut;
                console.log(`[Baileys:${s.id}] Connection closed. Reason: ${statusCode}. Reconnecting: ${shouldReconnect}`);

                if (shouldReconnect) {
                    s.connectionState = 'disconnected';
                    clearReconnectTimer(s);
                    s.reconnectTimer = setTimeout(() => {
                        startWhatsAppSession(s.id).catch(err => console.error(`[Baileys:${s.id}] Reconnect error:`, err.message));
                    }, 5000);
                } else {
                    s.connectionState = 'logged_out';
                    s.qrCodeString = null;
                    s.qrCodeDataUrl = null;
                    s.qrGeneratedAt = null;
                    console.log(`[Baileys:${s.id}] Logged out (401). Auto-clearing stale auth folder and generating a fresh QR code...`);
                    try {
                        if (fs.existsSync(s.sessionDir)) {
                            fs.rmSync(s.sessionDir, { recursive: true, force: true });
                        }
                    } catch (rmErr) {
                        console.warn(`[Baileys:${s.id}] Failed to clear auth folder:`, rmErr.message);
                    }
                    clearReconnectTimer(s);
                    s.reconnectTimer = setTimeout(() => {
                        startWhatsAppSession(s.id).catch(err => console.error(`[Baileys:${s.id}] Auto QR restart error:`, err.message));
                    }, 3000);
                }
            } else if (connection === 'open') {
                s.isConnected = true;
                s.connectionState = 'connected';
                s.qrCodeString = null;
                s.qrCodeDataUrl = null;
                s.qrGeneratedAt = null;
                s.connectedAt = new Date().toISOString();
                s.lastDisconnectReason = null;
                console.log(`\n✅ [Baileys:${s.id}] "${s.name}" CONNECTED as +${getConnectedPhone(s) || 'Bot'}\n`);
            }
        });

        // Listen for Incoming Messages
        s.sock.ev.on('messages.upsert', async ({ messages, type }) => {
            if (type !== 'notify') return;

            for (const msg of messages) {
                if (!msg.message || msg.key.fromMe || msg.key.remoteJid === 'status@broadcast') continue;

                const isGroup = msg.key.remoteJid.endsWith('@g.us');
                const chatJid = msg.key.remoteJid;
                const senderJid = isGroup ? (msg.key.participant || chatJid) : chatJid;
                const rawDigits = senderJid.replace(/[^0-9]/g, '');
                const cleanPhone = resolvePhoneFromJid(senderJid, rawDigits, s.sessionDir);
                const senderName = msg.pushName || 'Client';

                if (!isGroup) {
                    if (cleanPhone) s.jidMap.set(cleanPhone, chatJid);
                    if (rawDigits) s.jidMap.set(rawDigits, chatJid);
                }

                let text = msg.message.conversation ||
                    msg.message.extendedTextMessage?.text ||
                    msg.message.imageMessage?.caption ||
                    '';

                if (!text.trim()) continue;

                if (isGroup) {
                    const botJid = s.sock.user?.id ? (s.sock.user.id.split(':')[0] + '@s.whatsapp.net') : null;
                    const mentionedJids = msg.message.extendedTextMessage?.contextInfo?.mentionedJid || [];
                    const isTagged = (botJid && mentionedJids.includes(botJid)) ||
                        text.toLowerCase().includes('@luxenet') ||
                        text.toLowerCase().includes('@bot');

                    if (!isTagged) continue;
                    text = text.replace(/@\S+/g, '').trim();
                    if (!text) text = 'hi';
                }

                console.log(`[WhatsApp:${s.id}] ${isGroup ? '[Group] ' : ''}From +${cleanPhone} (${senderName}): "${text}"`);

                if (!s.webhookUrl && !s.usePhpCliFallback) {
                    continue;
                }

                try {
                    await s.sock.sendPresenceUpdate('composing', chatJid);
                    await delay(1200);

                    let replyText = null;
                    if (s.webhookUrl) {
                        try {
                            const response = await axios.post(s.webhookUrl, {
                                session: s.id,
                                phone: cleanPhone,
                                name: senderName,
                                message: text,
                            }, {
                                timeout: 10000,
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36',
                                }
                            });
                            replyText = response.data?.reply || null;
                        } catch (httpErr) {
                            if (s.usePhpCliFallback) {
                                const cliResult = await processMessageViaPhpCli(cleanPhone, senderName, text);
                                replyText = cliResult?.reply || null;
                            }
                        }
                    } else if (s.usePhpCliFallback) {
                        const cliResult = await processMessageViaPhpCli(cleanPhone, senderName, text);
                        replyText = cliResult?.reply || null;
                    }

                    if (replyText) {
                        await s.sock.sendMessage(chatJid, { text: replyText }, isGroup ? { quoted: msg } : {});
                        console.log(`[WhatsApp:${s.id}] Replied to ${isGroup ? 'group for' : '+'} ${cleanPhone}`);
                    }

                    await s.sock.sendPresenceUpdate('paused', chatJid);
                } catch (err) {
                    console.error(`[Error:${s.id}] Processing message from +${cleanPhone}:`, err.message);
                }
            }
        });
    } finally {
        s.isStarting = false;
    }
}

async function restartBotSession(sessionId, { wipeAuth = false } = {}) {
    const s = sessions.get(sessionId);
    if (!s) throw new Error(`Unknown session: ${sessionId}`);

    clearReconnectTimer(s);

    if (s.sock) {
        try {
            if (wipeAuth && s.isConnected) {
                await s.sock.logout();
            }
        } catch (err) {
            console.warn(`[Baileys:${s.id}] Logout warning:`, err.message);
        }

        try {
            s.sock.ev.removeAllListeners();
            s.sock.end(new Error('Admin requested restart'));
        } catch (err) {
            // Ignore close errors
        }
        s.sock = null;
    }

    s.isConnected = false;
    s.qrCodeString = null;
    s.qrCodeDataUrl = null;
    s.qrGeneratedAt = null;
    s.connectedAt = null;
    s.connectionState = 'connecting';

    if (wipeAuth && fs.existsSync(s.sessionDir)) {
        fs.rmSync(s.sessionDir, { recursive: true, force: true });
    }

    await startWhatsAppSession(s.id);
}

// -------------------------------------------------------------
// REST API Endpoints (For Laravel & Multi-Website Triggers)
// -------------------------------------------------------------

// All Sessions Overview (with QR Data URLs)
app.get('/sessions', (req, res) => {
    const map = {};
    for (const [id, s] of sessions.entries()) {
        map[id] = serializeSession(s, true);
    }
    res.json({
        sessions: map,
        count: sessions.size,
        port: PORT,
    });
});

// Health & Status (defaults to session1; pass ?session=session2 for Website 2)
app.get('/status', (req, res) => {
    const s = resolveSession(req);
    const all = {};
    for (const [id, item] of sessions.entries()) {
        all[id] = serializeSession(item, false);
    }
    res.json({
        ...serializeSession(s, false),
        sessions: all,
    });
});

// Live QR Code & Session State
app.get('/qr', (req, res) => {
    const s = resolveSession(req);
    const all = {};
    for (const [id, item] of sessions.entries()) {
        all[id] = serializeSession(item, true);
    }
    res.json({
        ...serializeSession(s, true),
        sessions: all,
    });
});

// Force Reconnect / Refresh QR
app.post('/reconnect', async (req, res) => {
    const s = resolveSession(req);
    try {
        await restartBotSession(s.id, { wipeAuth: false });
        return res.json({
            success: true,
            session: s.id,
            message: `${s.name} is reconnecting. A new QR code will appear shortly if not already linked.`,
            state: s.connectionState,
        });
    } catch (err) {
        console.error(`[Baileys:${s.id}] Reconnect failed:`, err.message);
        return res.status(500).json({ success: false, error: err.message });
    }
});

// Unlink Current Device, Wipe Session & Generate Fresh QR
app.post('/logout', async (req, res) => {
    const s = resolveSession(req);
    try {
        await restartBotSession(s.id, { wipeAuth: true });
        return res.json({
            success: true,
            session: s.id,
            message: `${s.name} session cleared. Scan the new QR code to link a device.`,
            state: s.connectionState,
        });
    } catch (err) {
        console.error(`[Baileys:${s.id}] Logout/reset failed:`, err.message);
        return res.status(500).json({ success: false, error: err.message });
    }
});

// Request 8-Digit Phone Pairing Code
app.post('/pairing-code', async (req, res) => {
    const s = resolveSession(req);
    const rawPhone = String(req.body?.phone || '').replace(/[^0-9]/g, '');
    if (rawPhone.length < 10 || rawPhone.length > 15) {
        return res.status(400).json({
            success: false,
            error: 'Enter a valid WhatsApp phone number with country code (e.g. 256763206676).',
        });
    }

    if (s.isConnected) {
        return res.status(400).json({
            success: false,
            error: `${s.name} is already connected. Unlink the current session first to pair another number.`,
        });
    }

    try {
        if (!s.sock) {
            await restartBotSession(s.id, { wipeAuth: false });
            await delay(2000);
        }

        const code = await s.sock.requestPairingCode(rawPhone);
        return res.json({
            success: true,
            session: s.id,
            phone: rawPhone,
            code,
        });
    } catch (err) {
        console.error(`[Baileys:${s.id}] Pairing code request failed:`, err.message);
        return res.status(500).json({
            success: false,
            error: 'Could not generate pairing code: ' + err.message,
        });
    }
});

/**
 * Resolve a WhatsApp @lid JID to its real phone number using Baileys' reverse mapping file.
 */
function resolvePhoneFromJid(jid, rawDigits, sessionDir) {
    if (!jid || !jid.endsWith('@lid')) {
        return rawDigits;
    }
    try {
        const reverseFile = path.join(sessionDir, `lid-mapping-${rawDigits}_reverse.json`);
        if (fs.existsSync(reverseFile)) {
            const mappedPhone = JSON.parse(fs.readFileSync(reverseFile, 'utf8'));
            if (mappedPhone && typeof mappedPhone === 'string') {
                return mappedPhone.replace(/[^0-9]/g, '');
            }
        }
    } catch (e) {
        // Fallback to rawDigits
    }
    return rawDigits;
}

/**
 * Direct local PHP CLI bridge to Laravel's WhatsAppBotBrainService when LiteSpeed WAF blocks HTTP POST.
 */
function processMessageViaPhpCli(phone, name, message) {
    return new Promise((resolve, reject) => {
        const laravelRoot = path.resolve(__dirname, '..');
        const rootSlash = laravelRoot.replace(/\\/g, '/');
        const phpCode = `
            require '${rootSlash}/vendor/autoload.php';
            $app = require_once '${rootSlash}/bootstrap/app.php';
            $kernel = $app->make(Illuminate\\Contracts\\Console\\Kernel::class);
            $kernel->bootstrap();
            $brain = $app->make(App\\Services\\WhatsAppBotBrainService::class);
            $res = $brain->processMessage($argv[1] ?? '', $argv[2] ?? 'Client', $argv[3] ?? '');
            echo '__JSON_START__' . json_encode(['success' => true, 'reply' => $res['reply'] ?? '']);
        `;
        execFile('php', ['-r', phpCode, String(phone), String(name || 'Client'), String(message)], {
            cwd: laravelRoot,
            timeout: 15000,
            maxBuffer: 1024 * 1024,
        }, (err, stdout) => {
            if (err) {
                return reject(err);
            }
            try {
                const out = String(stdout || '');
                const marker = out.indexOf('__JSON_START__');
                const jsonStr = marker >= 0 ? out.slice(marker + '__JSON_START__'.length).trim() : out.trim();
                resolve(JSON.parse(jsonStr));
            } catch (parseErr) {
                reject(parseErr);
            }
        });
    });
}

// Send Message Endpoint (pass optional "session": "session2" for Website 2; defaults to "session1")
app.post('/send', async (req, res) => {
    const s = resolveSession(req);
    const { to, message } = req.body;

    if (!to || !message) {
        return res.status(400).json({ success: false, error: 'Parameters "to" and "message" are required.' });
    }

    if (!s.isConnected || !s.sock) {
        return res.status(503).json({
            success: false,
            session: s.id,
            error: `WhatsApp ${s.name} (${s.id}) is not currently connected.`,
        });
    }

    try {
        const cleanTo = String(to).replace(/[^0-9]/g, '');
        const jid = s.jidMap.get(cleanTo) || (cleanTo.length >= 14 ? `${cleanTo}@lid` : `${cleanTo}@s.whatsapp.net`);

        await s.sock.sendPresenceUpdate('composing', jid);
        await delay(800);
        await s.sock.sendMessage(jid, { text: message });
        await s.sock.sendPresenceUpdate('paused', jid);

        return res.json({
            success: true,
            session: s.id,
            to: cleanTo,
            jid,
            timestamp: new Date().toISOString(),
        });
    } catch (err) {
        console.error(`[Error:${s.id}] Sending message via REST API:`, err.message);
        return res.status(500).json({ success: false, session: s.id, error: err.message });
    }
});

// Start the Express Server & Both WhatsApp Sessions
app.listen(PORT, () => {
    console.log(`[Server] Multi-Session WhatsApp REST API running on http://127.0.0.1:${PORT} (2 sessions enabled)`);
    for (const sessionId of sessions.keys()) {
        startWhatsAppSession(sessionId).catch(err => console.error(`[Fatal Error:${sessionId}]`, err));
    }
});
