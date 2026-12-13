# 🤖 Luxenet Baileys WhatsApp Bot & Gateway

Automated WhatsApp assistant for Luxenetworks powered by `@whiskeysockets/baileys` and connected directly to the **Laravel** backend.

---

## 🌟 Key Features

1. **Automatic Country Detection**:
   - Detects **Uganda (`+256`)** vs **Kenya (`+254`)** from the customer's phone prefix.
   - Tailors pricing and payment gateways:
     - 🇺🇬 **Uganda**: ioTec Pay (MTN / Airtel Mobile Money in UGX).
     - 🇰🇪 **Kenya**: Paystack (M-Pesa / Card in KES).
2. **Service Inquiries**:
   - 💻 Website & Custom Software Development
   - 🚀 Cloud VPS Hosting (specs & dynamic pricing)
   - 🌐 Web Hosting & Domain Registration
   - 🛠️ Technical Support
3. **Idea Execution ("Share your idea and we execute it")**:
   - Prompts clients to submit their startup or project vision.
   - Instantly forwards the idea details with a 1-click WhatsApp reply link to the **Admin's Personal Number**.
4. **Customer Complaints & Escalations**:
   - Logs customer complaints with a unique ticket number.
   - Instantly notifies the **Admin's Personal Number** with high-priority alert.
5. **Human-like Behavior**:
   - Adds realistic typing delays (`composing`) to protect the bot number from anti-spam triggers.

---

## 🚀 Quick Setup & Installation

### Step 1: Install Dependencies
Open your terminal in the `whatsapp-bot` folder:

```bash
cd whatsapp-bot
npm install
```

### Step 2: Configure Environment
Edit `.env`:
```env
PORT=3001
LARAVEL_API_URL=http://127.0.0.1:8000/api/whatsapp/incoming
ADMIN_WHATSAPP_NUMBER=2567XXXXXXXX   # Your personal phone number for alerts
```

### Step 3: Start the Bot & Pair with WhatsApp
Run:
```bash
npm start
```
* **Option A (QR Code)**: Scan the QR code displayed in the terminal using WhatsApp on your bot phone (*WhatsApp > Linked Devices > Link a Device*).
* **Option B (Pairing Code)**: Set `PAIRING_NUMBER=256700000000` in `.env`. The terminal will generate an 8-digit code to enter in WhatsApp (*Link with phone number*).

Once connected, your session will be saved in `auth_session/` and will reconnect automatically!

---

## 🛡️ Running 24/7 with PM2

To ensure the bot never stops and restarts automatically if the server reboots:

```bash
npm install -g pm2
pm2 start index.js --name "luxenet-bot"
pm2 save
pm2 startup
```

To view live incoming chats and logs:
```bash
pm2 logs luxenet-bot
```

---

## 📡 REST API (For Laravel integration)

* **Check status**: `GET http://127.0.0.1:3001/status`
* **Send message**:
  ```bash
  POST http://127.0.0.1:3001/send
  Content-Type: application/json

  {
    "to": "254712345678",
    "message": "Hello from Luxenet Laravel Backend!"
  }
  ```

