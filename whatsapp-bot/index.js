/**
 * Luxenetworks Baileys WhatsApp Service Gateway
 * Handles:
 * - Multi-device WhatsApp Web connection (QR code or 8-digit Pairing Code)
 * - Country detection (254 Kenya vs 256 Uganda)
 * - Automated customer inquiries, service menus, complaints & ideas
 * - ioTec Pay & Paystack payment prompting
 * - Instant forwarding to Admin personal number
 * - Express REST API for Laravel integration
 */

const {
    default: makeWASocket,
    useMultiFileAuthState,
    DisconnectReason,
    fetchLatestBaileysVersion,
    makeInMemoryStore,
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
const ADMIN_PHONE = process.env.ADMIN_WHATSAPP_NUMBER || '256763206676';
const PAIRING_NUMBER = process.env.PAIRING_NUMBER || ''; // Set in .env if using pairing code instead of QR
const SESSION_DIR = path.join(__dirname, 'auth_session');

let sock = null;
let isConnected = false;
let connectionState = 'initializing';
let qrCodeString = null;
let qrCodeDataUrl = null;
let qrGeneratedAt = null;
let connectedAt = null;
let lastDisconnectReason = null;
let reconnectTimer = null;
let isStarting = false;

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

function getConnectedPhone() {
    if (!sock?.user?.id) return null;
    return sock.user.id.split(':')[0].split('@')[0].replace(/[^0-9]/g, '') || null;
}

function clearReconnectTimer() {
    if (reconnectTimer) {
        clearTimeout(reconnectTimer);
        reconnectTimer = null;
    }
}

// Initialize Express App for Laravel REST Communication
const app = express();
app.use(express.json());

// -------------------------------------------------------------
// WhatsApp Baileys Initialization
// -------------------------------------------------------------
async function startWhatsAppBot() {
    if (isStarting) return;
    isStarting = true;
    clearReconnectTimer();

    try {
        connectionState = 'connecting';
        const sessionDir = SESSION_DIR;
        if (!fs.existsSync(sessionDir)) {
            fs.mkdirSync(sessionDir, { recursive: true });
        }

        const { state, saveCreds } = await useMultiFileAuthState(sessionDir);
        const { version, isLatest } = await fetchLatestBaileysVersion();
        console.log(`[Baileys] Starting WhatsApp client v${version.join('.')} (Latest: ${isLatest})`);

        sock = makeWASocket({
            version,
            logger: pino({ level: 'silent' }),
            printQRInTerminal: !PAIRING_NUMBER,
            auth: state,
            browser: ['Luxenet Engine', 'Chrome', '1.0.0'],
            syncFullHistory: false,
            generateHighQualityLinkPreview: true,
        });

        // Handle Phone Pairing Code (if requested in .env without scanning QR)
        if (PAIRING_NUMBER && !sock.authState.creds.registered) {
            setTimeout(async () => {
                try {
                    const code = await sock.requestPairingCode(PAIRING_NUMBER.replace(/[^0-9]/g, ''));
                    console.log(`\n========================================`);
                    console.log(`🔑 WHATSAPP PAIRING CODE: ${code}`);
                    console.log(`Open WhatsApp > Linked Devices > Link with Phone Number and enter this code.`);
                    console.log(`========================================\n`);
                } catch (err) {
                    console.error('[Baileys] Pairing code error:', err.message);
                }
            }, 3000);
        }

        // Save credentials when updated
        sock.ev.on('creds.update', saveCreds);

        // Connection Updates
        sock.ev.on('connection.update', async (update) => {
            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                isConnected = false;
                connectionState = 'qr_ready';
                qrCodeString = qr;
                qrCodeDataUrl = generateQrDataUrl(qr);
                qrGeneratedAt = new Date().toISOString();
                console.log('\n[Baileys] Scan the QR Code below with WhatsApp (or from Admin > WhatsApp Connect):');
                qrcode.generate(qr, { small: true });
            }

            if (connection === 'close') {
                isConnected = false;
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                lastDisconnectReason = statusCode || 'unknown';
                const shouldReconnect = statusCode !== DisconnectReason.loggedOut;
                console.log(`[Baileys] Connection closed. Reason code: ${statusCode}. Reconnecting: ${shouldReconnect}`);

                if (shouldReconnect) {
                    connectionState = 'disconnected';
                    clearReconnectTimer();
                    reconnectTimer = setTimeout(() => {
                        startWhatsAppBot().catch(err => console.error('[Baileys] Reconnect error:', err.message));
                    }, 5000);
                } else {
                    connectionState = 'logged_out';
                    qrCodeString = null;
                    qrCodeDataUrl = null;
                    qrGeneratedAt = null;
                    console.log('[Baileys] Logged out. Use Admin > WhatsApp Connect to unlink/reset and scan a new QR code.');
                }
            } else if (connection === 'open') {
                isConnected = true;
                connectionState = 'connected';
                qrCodeString = null;
                qrCodeDataUrl = null;
                qrGeneratedAt = null;
                connectedAt = new Date().toISOString();
                lastDisconnectReason = null;
                console.log('\n========================================');
                console.log('✅ LUXENET WHATSAPP BOT CONNECTED!');
                console.log(`📱 Connected as: ${getConnectedPhone() || 'Bot'}`);
                console.log('========================================\n');
            }
        });

        // Listen for Incoming Messages
        sock.ev.on('messages.upsert', async ({ messages, type }) => {
            if (type !== 'notify') return;

            for (const msg of messages) {
                // Ignore messages from status broadcast or own messages
                if (!msg.message || msg.key.fromMe || msg.key.remoteJid === 'status@broadcast') continue;

                const isGroup = msg.key.remoteJid.endsWith('@g.us');
                const chatJid = msg.key.remoteJid;
                const senderJid = isGroup ? (msg.key.participant || chatJid) : chatJid;
                const rawDigits = senderJid.replace(/[^0-9]/g, '');
                const cleanPhone = resolvePhoneFromJid(senderJid, rawDigits, sessionDir);
                const senderName = msg.pushName || 'Client';

                if (!isGroup) {
                    if (cleanPhone) jidMap.set(cleanPhone, chatJid);
                    if (rawDigits) jidMap.set(rawDigits, chatJid);
                }

                // Extract message text content
                let text = msg.message.conversation ||
                    msg.message.extendedTextMessage?.text ||
                    msg.message.imageMessage?.caption ||
                    '';

                if (!text.trim()) continue;

                // In groups: only trigger if someone mentions the bot (@Luxenetworks or @bot)
                if (isGroup) {
                    const botJid = sock.user?.id ? (sock.user.id.split(':')[0] + '@s.whatsapp.net') : null;
                    const mentionedJids = msg.message.extendedTextMessage?.contextInfo?.mentionedJid || [];
                    const isTagged = (botJid && mentionedJids.includes(botJid)) ||
                        text.toLowerCase().includes('@luxenet') ||
                        text.toLowerCase().includes('@bot');

                    if (!isTagged) continue; // Ignore normal group conversations

                    // Strip the tag from the text prompt
                    text = text.replace(/@\S+/g, '').trim();
                    if (!text) text = 'hi';
                }

                console.log(`[WhatsApp Inbound] ${isGroup ? '[Group] ' : ''}From +${cleanPhone} (${senderName}): "${text}"`);

                try {
                    // Show human-like "typing..." status
                    await sock.sendPresenceUpdate('composing', chatJid);
                    await delay(1200);

                    // Forward incoming message to Laravel Backend (with direct PHP CLI fallback if LiteSpeed WAF returns 403)
                    let replyText = null;
                    try {
                        const response = await axios.post(LARAVEL_API_URL, {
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
                        const cliResult = await processMessageViaPhpCli(cleanPhone, senderName, text);
                        replyText = cliResult?.reply || null;
                    }

                    if (replyText) {
                        await sock.sendMessage(chatJid, { text: replyText }, isGroup ? { quoted: msg } : {});
                        console.log(`[WhatsApp Outbound] Replied to ${isGroup ? 'group for' : '+'} ${cleanPhone}`);
                    }

                    await sock.sendPresenceUpdate('paused', chatJid);
                } catch (err) {
                    console.error(`[Error] Processing message from +${cleanPhone}:`, err.message);
                    if (err.response) {
                        console.error('[Error Details]', err.response.data);
                    }
                }
            }
        });
    } finally {
        isStarting = false;
    }
}

async function restartBotSession({ wipeAuth = false } = {}) {
    clearReconnectTimer();

    if (sock) {
        try {
            if (wipeAuth && isConnected) {
                await sock.logout();
            }
        } catch (err) {
            console.warn('[Baileys] Logout warning:', err.message);
        }

        try {
            sock.ev.removeAllListeners();
            sock.end(new Error('Admin requested restart'));
        } catch (err) {
            // Ignore close errors
        }
        sock = null;
    }

    isConnected = false;
    qrCodeString = null;
    qrCodeDataUrl = null;
    qrGeneratedAt = null;
    connectedAt = null;
    connectionState = 'connecting';

    if (wipeAuth && fs.existsSync(SESSION_DIR)) {
        fs.rmSync(SESSION_DIR, { recursive: true, force: true });
    }

    await startWhatsAppBot();
}

// -------------------------------------------------------------
// REST API Endpoints (For Laravel & Admin Triggers)
// -------------------------------------------------------------

// Health & Status
app.get('/status', (req, res) => {
    res.json({
        online: isConnected,
        state: connectionState,
        user: sock?.user || null,
        phone: getConnectedPhone(),
        qrAvailable: Boolean(qrCodeString),
        qrGeneratedAt,
        connectedAt,
        lastDisconnectReason,
        port: PORT,
    });
});

// Live QR Code & Session State (Polled by Laravel Admin Panel)
app.get('/qr', (req, res) => {
    res.json({
        online: isConnected,
        state: connectionState,
        user: sock?.user || null,
        phone: getConnectedPhone(),
        qrAvailable: Boolean(qrCodeString),
        qr: qrCodeString,
        qrDataUrl: qrCodeDataUrl,
        qrGeneratedAt,
        connectedAt,
        lastDisconnectReason,
        port: PORT,
    });
});

// Force Reconnect / Refresh QR (preserves saved auth_session if still valid)
app.post('/reconnect', async (req, res) => {
    try {
        await restartBotSession({ wipeAuth: false });
        return res.json({
            success: true,
            message: 'WhatsApp service reconnecting. A new QR code will appear shortly if not already linked.',
            state: connectionState,
        });
    } catch (err) {
        console.error('[Baileys] Reconnect failed:', err.message);
        return res.status(500).json({ success: false, error: err.message });
    }
});

// Unlink Current Device, Wipe Session & Generate Fresh QR
app.post('/logout', async (req, res) => {
    try {
        await restartBotSession({ wipeAuth: true });
        return res.json({
            success: true,
            message: 'WhatsApp session cleared. Scan the new QR code to link a device.',
            state: connectionState,
        });
    } catch (err) {
        console.error('[Baileys] Logout/reset failed:', err.message);
        return res.status(500).json({ success: false, error: err.message });
    }
});

// Request 8-Digit Phone Pairing Code (Alternative to scanning QR)
app.post('/pairing-code', async (req, res) => {
    const rawPhone = String(req.body?.phone || '').replace(/[^0-9]/g, '');
    if (rawPhone.length < 10 || rawPhone.length > 15) {
        return res.status(400).json({
            success: false,
            error: 'Enter a valid WhatsApp phone number with country code (e.g. 256763206676).',
        });
    }

    if (isConnected) {
        return res.status(400).json({
            success: false,
            error: 'WhatsApp is already connected. Unlink the current session first to pair another number.',
        });
    }

    try {
        if (!sock) {
            await restartBotSession({ wipeAuth: false });
            await delay(2000);
        }

        const code = await sock.requestPairingCode(rawPhone);
        return res.json({
            success: true,
            phone: rawPhone,
            code,
        });
    } catch (err) {
        console.error('[Baileys] Pairing code request failed:', err.message);
        return res.status(500).json({
            success: false,
            error: 'Could not generate pairing code: ' + err.message,
        });
    }
});

// Map of clean numeric ID -> full WhatsApp JID (supports both @s.whatsapp.net and @lid)
const jidMap = new Map();

/**
 * Resolve a WhatsApp @lid JID (e.g. 109226017951841@lid) to its real phone number (e.g. 256763206676)
 * using Baileys' auth_session/lid-mapping-{lid}_reverse.json file when available.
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
        // Fallback to rawDigits if reverse mapping cannot be read
    }
    return rawDigits;
}

/**
 * Direct local PHP CLI bridge to Laravel's WhatsAppBotBrainService when LiteSpeed WAF blocks HTTP POST /api/whatsapp/incoming with 403.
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

// Send Message Endpoint (Called by Laravel /admin or webhook)
app.post('/send', async (req, res) => {
    const { to, message } = req.body;

    if (!to || !message) {
        return res.status(400).json({ success: false, error: 'Parameters "to" and "message" are required.' });
    }

    if (!isConnected || !sock) {
        return res.status(503).json({ success: false, error: 'WhatsApp service is not currently connected.' });
    }

    try {
        const cleanTo = to.replace(/[^0-9]/g, '');
        const jid = jidMap.get(cleanTo) || (cleanTo.length >= 14 ? `${cleanTo}@lid` : `${cleanTo}@s.whatsapp.net`);

        await sock.sendPresenceUpdate('composing', jid);
        await delay(800);
        await sock.sendMessage(jid, { text: message });
        await sock.sendPresenceUpdate('paused', jid);

        return res.json({ success: true, to: cleanTo, jid, timestamp: new Date().toISOString() });
    } catch (err) {
        console.error('[Error] Sending message via REST API:', err.message);
        return res.status(500).json({ success: false, error: err.message });
    }
});

// Start the Express Server
app.listen(PORT, () => {
    console.log(`[Server] WhatsApp REST API running on http://127.0.0.1:${PORT}`);
    startWhatsAppBot().catch(err => console.error('[Fatal Error] Starting WhatsApp bot:', err));
});

