<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms and Conditions | LuxeNetworks</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --navy: #f8fafc;
            --navy-card: #ffffff;
            --gold: #b8962a;
            --gold-soft: rgba(184, 150, 42, 0.12);
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
        }
        [data-theme="dark"] {
            --navy: #080f18;
            --navy-card: #0f1926;
            --gold: #d4af37;
            --gold-soft: rgba(212, 175, 55, 0.14);
            --text: #e2e8f0;
            --muted: #94a3b8;
            --border: rgba(255, 255, 255, 0.1);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--navy);
            color: var(--text);
            line-height: 1.7;
        }
        header {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(6, 13, 20, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: 14px 8%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .brand img { height: 40px; width: auto; display: block; }
        .nav-actions { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid var(--border);
            color: var(--text);
            background: rgba(255, 255, 255, 0.04);
            transition: all 0.2s ease;
        }
        .btn:hover { border-color: var(--gold); color: var(--gold); }
        .btn-primary { background: var(--gold); color: #060d14; border-color: var(--gold); }
        .btn-primary:hover { opacity: 0.9; color: #060d14; }
        main {
            max-width: 960px;
            margin: 40px auto 70px;
            padding: 0 20px;
        }
        .doc-hero {
            background: var(--navy-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 36px;
            margin-bottom: 28px;
            text-align: center;
            box-shadow: var(--lx-shadow);
        }
        .doc-hero img {
            height: 48px;
            width: auto;
            margin: 0 auto 18px;
            display: block;
            background: #0f172a;
            padding: 6px 14px;
            border-radius: 10px;
        }
        .doc-hero h1 {
            font-size: 28px;
            font-weight: 800;
            color: var(--text);
            margin-bottom: 8px;
        }
        .doc-meta {
            color: var(--muted);
            font-size: 14px;
        }
        .doc-tabs {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 22px;
            flex-wrap: wrap;
        }
        .card {
            background: var(--navy-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 36px;
            margin-bottom: 28px;
        }
        .card-title-badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--gold);
            background: var(--gold-soft);
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 12px;
        }
        h2.doc-heading {
            font-size: 24px;
            font-weight: 800;
            color: var(--text);
            margin-bottom: 6px;
        }
        .sub-meta {
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 26px;
            padding-bottom: 18px;
            border-bottom: 1px solid var(--border);
        }
        h3.section-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--gold);
            margin-top: 26px;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        p.clause {
            font-size: 14.5px;
            color: var(--text);
            margin-bottom: 10px;
        }
        .checklist {
            list-style: none;
            margin: 14px 0 18px;
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }
        .checklist li {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .box-icon {
            color: var(--gold);
            font-size: 16px;
            line-height: 1.4;
            flex-shrink: 0;
        }
        .sig-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
            margin-top: 16px;
        }
        .sig-box {
            border: 1px dashed rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            padding: 18px;
            font-size: 14px;
        }
        .sig-box strong { display: block; color: #fff; margin-bottom: 10px; }
        .sig-line { margin-top: 14px; color: var(--muted); }
        footer {
            border-top: 1px solid var(--border);
            padding: 28px 8%;
            text-align: center;
            color: var(--muted);
            font-size: 13px;
        }
        @media print {
            header, .doc-tabs, .no-print { display: none !important; }
            body { background: #ffffff; color: #111827; }
            .doc-hero, .card { background: #ffffff; border: 1px solid #d1d5db; color: #111827; }
            h2.doc-heading, .doc-hero h1, .sig-box strong { color: #111827; }
            h3.section-title { color: #001f3f; }
            p.clause, .checklist li { color: #1f2937; }
        }
    </style>
</head>
<body class="lx-body">
    @include('partials.frontend_header')

    <main>
        <div class="doc-hero">
            <img src="{{ asset('images/logo-light.png') }}" alt="LuxeNetworks">
            <h1>Terms and Conditions</h1>
            <p class="doc-meta">LuxeNetworks &bull; Kampala, Uganda &bull; Phone: +256 701 783 126</p>
        </div>

        <!-- TERMS AND CONDITIONS -->
        <section id="terms-and-conditions" class="card">
            <h2 class="doc-heading">TERMS AND CONDITIONS</h2>
            <p class="sub-meta">LuxeNetworks &bull; Kampala, Uganda &bull; Phone: +256 701 783 126 &bull; Last Updated: November 14, 2026</p>

            <h3 class="section-title">1. Introduction</h3>
            <p class="clause">1.1. These Terms and Conditions ("Terms") govern the provision of services by LuxeNetworks ("the Provider", "we", "us"), to any individual or organization ("the Client", "you") who engages the Provider for software development, web development, hosting, domain, consulting, or related ICT services.</p>
            <p class="clause">1.2. By engaging the Provider's services, requesting a quote, making payment, or accepting delivery of any work, the Client agrees to be bound by these Terms.</p>
            <p class="clause">1.3. These Terms apply in addition to any specific agreement, Memorandum of Understanding (MOU), Non-Disclosure Agreement (NDA), or Statement of Work signed between the Provider and the Client. Where a specific signed agreement conflicts with these Terms, the signed agreement takes precedence on the matters it covers.</p>

            <h3 class="section-title">2. Services Offered</h3>
            <p class="clause">2.1. The Provider offers services which may include, but are not limited to: (a) custom software and web application development; (b) website design, development, and maintenance; (c) domain registration and management guidance; (d) hosting setup and server configuration; (e) database and email service setup; (f) technical consulting, troubleshooting, and support.</p>
            <p class="clause">2.2. The exact scope of services for any engagement will be agreed in writing (via quote, invoice, email confirmation, or signed agreement) before work begins.</p>

            <h3 class="section-title">3. Quotes, Payment, and Billing</h3>
            <p class="clause">3.1. All work is quoted in advance. Quotes are valid for 14 days from the date issued unless otherwise stated.</p>
            <p class="clause">3.2. A deposit may be required before work commences, with the balance due upon delivery or per an agreed payment schedule.</p>
            <p class="clause">3.3. Once a project's codebase, website, or deliverable has been handed over to the Client, any further consultation, modification, troubleshooting, or support requested by the Client will be treated as a new, separate engagement and billed at the Provider's prevailing rates, agreed in writing before work begins.</p>
            <p class="clause">3.4. Late payments may attract a surcharge of 5% per month and the Provider reserves the right to suspend ongoing work or support until outstanding invoices are settled.</p>
            <p class="clause">3.5. All prices are exclusive of applicable taxes unless stated otherwise.</p>

            <h3 class="section-title">4. Client Responsibilities</h3>
            <p class="clause">4.1. The Client is responsible for providing timely feedback, content, access credentials, and any information reasonably required for the Provider to complete the agreed work.</p>
            <p class="clause">4.2. Once a deliverable (codebase, website, domain, hosting account, etc.) has been handed over to the Client, the Client assumes full responsibility for its hosting, security, backups, domain renewal, and ongoing management, unless a separate maintenance agreement is in place.</p>
            <p class="clause">4.3. The Client is responsible for ensuring it has the right to use any content, media, trademarks, or third-party material it supplies to the Provider for use in the project.</p>

            <h3 class="section-title">5. Limitation of Liability</h3>
            <p class="clause">5.1. The Provider shall not be liable for any loss, damage, downtime, data loss, financial loss, or other consequence arising from: (a) the Client's transfer of a domain, codebase, or hosting to another provider; (b) actions taken by the Client or third parties on a delivered project after handover; (c) third-party services, plugins, hosting providers, or infrastructure outside the Provider's direct control; (d) events arising after delivery of the agreed deliverable.</p>
            <p class="clause">5.2. The Provider's total liability for any claim arising from its services shall not exceed the total fees paid by the Client for the specific engagement giving rise to the claim.</p>
            <p class="clause">5.3. Nothing in these Terms excludes liability that cannot be excluded under applicable Ugandan law.</p>

            <h3 class="section-title">6. Intellectual Property</h3>
            <p class="clause">6.1. Unless otherwise agreed in writing, ownership of custom-developed code, designs, and deliverables transfers to the Client upon full payment, except where the Provider continues to manage, host, or maintain the codebase under an ongoing arrangement with the Client. In such cases, the Client bears all costs for such management, changes, and support, and ownership transfer is governed by the terms of that ongoing arrangement rather than this clause.</p>
            <p class="clause">6.2. This excludes any third-party licensed software, open-source libraries, or pre-existing tools/frameworks used in the deliverable, which remain subject to their own license terms.</p>
            <p class="clause">6.3. The Provider retains the right to showcase completed work in its portfolio, unless the Client requests confidentiality in writing.</p>

            <h3 class="section-title">7. Confidentiality</h3>
            <p class="clause">7.1. Both parties agree to keep confidential any non-public business, technical, or financial information shared during the engagement, and not disclose it to third parties without written consent, except as required by law.</p>
            <p class="clause">7.2. This obligation survives the completion or termination of any engagement.</p>

            <h3 class="section-title">8. Warranties and Support</h3>
            <p class="clause">8.1. The Provider warrants that delivered work will substantially conform to the agreed specifications at the time of handover.</p>
            <p class="clause">8.2. Except as expressly stated, services are provided "as is" without further warranty. Any bug-fix or warranty period, if offered, will be specified in writing for the particular engagement.</p>
            <p class="clause">8.3. Support beyond any agreed warranty period is billed per Section 3.3.</p>

            <h3 class="section-title">9. Termination</h3>
            <p class="clause">9.1. Either party may terminate an ongoing engagement with 14 days' written notice. The Client remains liable for payment of all work completed up to the date of termination.</p>
            <p class="clause">9.2. The Provider reserves the right to suspend or terminate services for non-payment or breach of these Terms.</p>

            <h3 class="section-title">10. Force Majeure</h3>
            <p class="clause">10.1. Neither party shall be liable for any delay or failure to perform its obligations under these Terms caused by events beyond its reasonable control, including but not limited to power outages, internet or fibre connectivity failures, natural disasters, civil unrest, government action, or other events of force majeure.</p>
            <p class="clause">10.2. The affected party shall notify the other party as soon as reasonably possible and use reasonable efforts to resume performance once the event has passed.</p>

            <h3 class="section-title">11. Dispute Resolution</h3>
            <p class="clause">11.1. In the event of a dispute arising from these Terms or any engagement, the parties shall first attempt to resolve the matter through good-faith negotiation between the parties.</p>
            <p class="clause">11.2. If the dispute is not resolved within 30 days of being raised, either party may refer the matter to mediation before pursuing litigation in the courts of Uganda.</p>

            <h3 class="section-title">12. Data Protection</h3>
            <p class="clause">12.1. Where the Provider processes or has access to personal data belonging to the Client or the Client's end users (including through database, email, or hosting services), the Provider shall handle such data in accordance with Uganda's Data Protection and Privacy Act, 2019.</p>
            <p class="clause">12.2. The Provider shall take reasonable technical and organizational measures to protect such data against unauthorized access, loss, or disclosure.</p>
            <p class="clause">12.3. Upon termination of an engagement, the Provider shall, at the Client's written request, delete or return any Client data in its possession, except where retention is required by law.</p>

            <h3 class="section-title">13. General Provisions</h3>
            <p class="clause">13.1. <strong>Entire Agreement.</strong> These Terms, together with any signed agreement, written quote, or other agreed form of communication, constitute the entire understanding between the parties regarding the services covered.</p>
            <p class="clause">13.2. <strong>Amendments.</strong> The Provider may update these Terms from time to time; continued engagement of services after such updates constitutes acceptance.</p>
            <p class="clause">13.3. <strong>Governing Law.</strong> These Terms are governed by and construed in accordance with the laws of Uganda.</p>
            <p class="clause">13.4. <strong>Severability.</strong> If any provision is found invalid or unenforceable, the remaining provisions remain in full force.</p>
            <p class="clause">13.5. <strong>Contact.</strong> For questions regarding these Terms, contact LuxeNetworks in Kampala, Uganda, or +256 701 783 126.</p>
        </section>
    </main>

    @include('partials.frontend_footer')
</body>
</html>

