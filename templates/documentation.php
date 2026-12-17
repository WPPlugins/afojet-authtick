<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

?>
<div class="wrap">
    <h1>Setup guide</h1>

    <div class="accordion">

    <h2 class="accordion-header">🧩 Show the login form anywhere (shortcode)</h2>
    <div class="accordion-content">
        <p>My Account works automatically. To add the form to any page, popup, Elementor / Divi / Gutenberg layout, use:</p>
        <pre class="code">[afojet_whatsapp_login]
[afojet_whatsapp_login show="login"]
[afojet_whatsapp_login show="register" layout="compact"]</pre>
        <p>Theme developers can copy <code>templates/login-card.php</code> to <code>yourtheme/afojet-whatsapp-otp/login-card.php</code> to change the markup.</p>
    </div>
    <h2 class="accordion-header">⚡ Quick setup with the Afojet WhatsApp API</h2>
    <div class="accordion-content">
        <p>The easiest way to send WhatsApp codes: no Meta developer app, token or phone number ID.</p>
        <ol>
            <li>Create a free account at <a class="link" href="https://www.afojet.com/services/whatsapp-api" target="_blank" rel="noopener">afojet.com WhatsApp API</a> and connect your WhatsApp Business number (a few clicks with Meta's sign-up window).</li>
            <li>Under <strong>Templates</strong> create a template with the category <strong>Authentication</strong> (for example <code>login_otp</code>) and wait for Meta to approve it (usually minutes).</li>
            <li>Under <strong>Developers</strong> click <strong>Create API key</strong> and copy the key (it starts with <code>afo_wa_</code>).</li>
            <li>In <strong>AuthTick → Connect</strong> choose <strong>Afojet WhatsApp API</strong>, paste the key, the template name and its language, and save.</li>
            <li>Open <strong>Send Test</strong> and send a code to your own number.</li>
        </ol>
        <p>Meta charges each authentication message to your WhatsApp account; Afojet adds a small platform fee from your Afojet wallet. See <a class="link" href="https://www.afojet.com/docs/whatsapp-api" target="_blank" rel="noopener">the API docs</a>.</p>
    </div>

    <h2 class="accordion-header">✉️ Email codes</h2>
    <div class="accordion-content">
        <ol>
            <li>In <strong>AuthTick → Connect</strong> choose <strong>Email</strong> (email only) or <strong>WhatsApp or email</strong> (customers pick on the login form).</li>
            <li>Codes are sent with your site's normal email. Install an SMTP plugin (for example WP Mail SMTP) so they land in the inbox, not spam.</li>
            <li>Use <strong>Send Test → Email</strong> to check delivery.</li>
        </ol>
        <p>With email only, new customers verify their email address with a code and may add a phone number (optional).</p>
    </div>

        <h2 class="accordion-header">📲 How to generate WhatsApp Cloud API Token?</h2>
        <div class="accordion-content">
            <h2>Step 1: Create a Facebook App</h2>
            <ol>
                <li>Go to <a class="link" href="https://developers.facebook.com/" target="_blank">Meta for Developers</a>.</li>
                <li>Click "My Apps" &gt; "Create App", choose "Business", and continue.</li>
                <li>Name your app, link a business account, and create it.</li>
            </ol>

            <h2>Step 2: Enable WhatsApp Business API</h2>
            <ol>
                <li>On your App Dashboard, find WhatsApp under "Add Products".</li>
                <li>Click "Set up".</li>
            </ol>

            <h2>Step 3: Get API Credentials</h2>
            <ol>
                <li>Go to "WhatsApp" → "Getting Started".</li>
                <li>Click "Generate Token" (valid 24 hours).</li>
                <li>To generate a permanent token, follow the next step.</li>
            </ol>

            <h2>Step 4: Generate Permanent Access Token</h2>
            <ol>
                <li>Visit <a class="link" href="https://business.facebook.com/settings/" target="_blank">Meta Business Settings</a>.</li>
                <li>Go to "Users" → "System Users".</li>
                <li>Create a new Admin user and assign your app.</li>
                <li>Generate a token with full WhatsApp access.</li>
            </ol>

            <h2>Step 5: Add Billing Information</h2>
            <ol>
                <li>Go to "WhatsApp Accounts" → "Billing".</li>
                <li>Add a valid payment method.</li>
            </ol>

            <h2>Step 6: Get Your API Credentials</h2>
            <ol>
                <li>Under "API Setup", note your Phone Number ID and Business Account ID.</li>
            </ol>

            <h2>Step 7: Test API</h2>
            <pre class="code">
curl -X POST "https://graph.facebook.com/v19.0/{PHONE_NUMBER_ID}/messages"
-H "Authorization: Bearer {ACCESS_TOKEN}"
-H "Content-Type: application/json"
-d '{
  "messaging_product": "whatsapp",
  "to": "{RECIPIENT_PHONE_NUMBER}",
  "type": "text",
  "text": { "body": "Hello, this is a test message from my WhatsApp Business API!" }
}'
            </pre>

            <h2><b>Optional:</b>Apply for Business Verification</h2>
            <ol>
                <li>Go to "Business Settings" → "Security Center".</li>
                <li>Start verification, upload docs, wait for approval.</li>
            </ol>

            <h2>Pricing Info</h2>
            <p>WhatsApp Business API charges vary per region. See latest prices here: 
                <a class="link" href="https://developers.facebook.com/docs/whatsapp/pricing" target="_blank">WhatsApp Business Pricing</a>
            </p>

            <h2>✅ Need Help?</h2>
            <p>If you need help setting up the API Token, contact us at <a href="mailto:afojet.com@gmail.com">afojet.com@gmail.com</a></p>
            <p><strong>Optional paid setup:</strong> $20 per API setup.<br>
            <em>Note: This is completely optional. The plugin works if you have your own API access.</em></p>
        </div>
    </div>
    
    <div class="accordion">
    <h2 class="accordion-header">🧪 How to Test If WhatsApp API Is Working</h2>
    <div class="accordion-content">
        <h2>Follow These Steps:</h2>
        <ol>
            <li>Go to <strong>AuthTick → Send Test</strong> tab in the plugin settings.</li>
            <li>Enter a <strong>valid WhatsApp number</strong> (with country code) in the "Recipient Number" field.</li>
            <li>The <strong>Phone Number ID</strong> and <strong>Access Token</strong> are auto-filled from your saved plugin settings.</li>
            <li>Click on the <strong>Send Test Message</strong> button.</li>
            <li>Wait a few seconds for the message to be processed.</li>
        </ol>

        <h3>✅ Successful Test Indicators</h3>
        <ul>
            <li>The recipient receives the WhatsApp message instantly.</li>
            <li>The response section displays a success message like:</li>
            <pre class="code" style="background:#f9f9f9;">
{
  "messaging_product": "whatsapp",
  "contacts": [
    {
      "input": "+919XXXXXXXXX",
      "wa_id": "919XXXXXXXXX"
    }
  ],
  "messages": [
    {
      "id": "wamid.HBgMOT..."
    }
  ]
}
            </pre>
        </ul>

        <h3>⚠️ Troubleshooting Errors</h3>
        <ul>
            <li>Check that the <strong>Access Token</strong> is valid (not expired).</li>
            <li>Make sure the recipient number is <strong>added as a test number</strong> in Meta Developer Dashboard (for dev apps).</li>
            <li>If you see an <code>error</code> in the response, verify your API credentials or WhatsApp setup.</li>
            <li>You can regenerate your token from <a href="https://developers.facebook.com/" target="_blank">Meta for Developers</a> dashboard if needed.</li>
        </ul>

        <p>Need help? Contact us at <a href="mailto:afojet.com@gmail.com">afojet.com@gmail.com</a></p>
    </div>
</div>


    <div class="accordion">
        <h2 class="accordion-header">🔐 Create WhatsApp Authentication Template</h2>
        <div class="accordion-content">
            <h2>Step 1: Access Template Manager</h2>
            <ol>
                <li>Go to <a href="https://business.facebook.com/" target="_blank">Meta Business Manager</a>.</li>
                <li>Navigate to "WhatsApp Manager" → "Message Templates".</li>
                <li>Click "Create New".</li>
            </ol>

            <h2>Step 2: Choose Authentication Template</h2>
            <ol>
                <li>Select "Authentication" as category.</li>
                <li>Template Name: <code>verify_code_user</code></li>
                <li>Choose delivery method:
                    <ul>
                        <li>Zero-Tap Auto-Fill</li>
                        <li>One-Tap Auto-Fill</li>
                        <li><strong>Copy Code (Recommended)</strong></li>
                    </ul>
                </li>
            </ol>

            <h2>Step 3: Add Template Message</h2>
            <p><code>{{code}} is your verification code.</code></p>
            <ul>
                <li>Add security notes (e.g., "Don't share this code.")</li>
                <li>Add expiry: e.g., "Valid for 10 minutes"</li>
            </ul>

            <h2>Step 4: Set Expiry Time</h2>
            <p>Default is 10 minutes. Adjust as needed.</p>

            <h2>Step 5: Submit for Approval</h2>
            <p>Click “Submit” and wait for approval (up to 24 hours).</p>
        </div>
    </div>


</div>
