# 🔐 Multi-Tenant Channel Integration - BYOK Setup Guide

**Type:** Bring Your Own Keys (BYOK)  
**Date:** April 12, 2026

---

## 📋 Overview

यह guide आपके लिए है आपकी **Twilio VoIP** और **WhatsApp** integrations को अपने tenant में configure करने के लिए।

**Important:** 
- आप अपनी keys रखते हो - हम सिर्फ encrypt करके store करते हैं
- हर tenant अपनी separate credentials रख सकता है
- WhatsApp phone number IDs globally unique होंगे (कोई दूसरा उसी WABA को use नहीं कर सकता)

---

## 🎛️ Setup करने के Steps

### **Step 1: Dashboard में जाओ**
```
Settings → Channels
```

दिखेंगे 2 sections:
- Twilio (VoIP Calling)
- WhatsApp (Messaging)

---

## 📞 **Twilio Setup (VoIP)**

### **What You Need:**
1. Twilio Account SID
2. Twilio Auth Token  
3. Twilio FROM Number (caller ID)

### **जहाँ से मिलेगा:**

1. **Twilio Console खोलो:** https://www.twilio.com/console
2. **Login करो** अपने account में
3. **Home page पर देखो:**
   - `Account SID` - बड़ी ID (AC से शुरू होगी)
   - `Auth Token` - password जैसा (देख सकते हो अगर "reveal" दबाओ)
4. **Verified Caller IDs:**
   - Dashboard → Phone Numbers → Verified Caller IDs
   - तुम्हारा phone number (जिससे call जाएगा) - format: `+91XXXXXXXXXX`

### **Dashboard में भरो:**

```
Twilio Account SID:     AC1234567890abcdef1234...
Auth Token:             abc123def456ghi789jkl...
FROM Number:            +918899887766
```

**Click:** `Save Twilio Settings`

✅ **Done! अब customers को calls आएंगी तुम्हारे number से**

---

## 💬 **WhatsApp Setup (Messaging)**

### **What You Need:**
1. WhatsApp Phone Number ID
2. WhatsApp Access Token
3. WhatsApp Verify Token
4. WhatsApp App Secret

### **जहाँ से मिलेगा?**

#### **Option 1: Meta Business Suite (Recommended)**

1. **जाओ:** https://www.whatsapp.com/business/
2. **Click:** "Get White Badge" या "Setup"
3. **Meta Business Account setup करो**
4. **WhatsApp Business App create करो**
5. **Phone Number verify करो** (तुम्हारा number)
6. **Meta App Dashboard खोलो:**
   - Settings → Users and Permissions → System Users
   - "Generate Token" करो (Permanent)
   - Token copy करो

#### **Option 2: Using Cloud API (Advanced)**

1. **Meta App Dashboard:** https://developers.facebook.com
2. **My Apps → Create App**
3. **App Type:** `Business`
4. **Features:** WhatsApp Cloud API enable करो
5. **API Access:**
   - Phone Number ID: Settings → Phone Numbers section में
   - Access Token: Settings → App Roles → Generate Token

### **Webhook Configuration:**

Meta को बताना होगा कि **messages कहाँ भेजे:**

1. **Meta App Dashboard खोलो**
2. **WhatsApp → Configuration**
3. **Webhook URL set करो:**
   ```
   https://yourdomain.com/api/whatsapp/webhook
   ```
4. **Verify Token set करो** (कुछ भी, remember करो)
   - **Iska value यहाँ dashboard में भरेगे**

### **Dashboard में भरो:**

```
WhatsApp Phone Number ID:   120900123456789
Access Token:               EAAb1234...abc123... (long token)
Verify Token:               my_secret_verify_token_123
App Secret:                 abc123def456... (from Meta console)
```

**Click:** `Save WhatsApp Settings`

✅ **Done! अब messages receive होंगे automatically**

---

## 🔒 Security Guide

### **Encrypted Fields** (लॉक में रहते हैं)
```
❌ Twilio Auth Token - view नहीं कर सकते बाद में
❌ WhatsApp Access Token - view नहीं कर सकते
❌ App Secret - view नहीं कर सकते
```

**क्यों?** क्योंकि ये sensitive हैं। अगर change करना हो, नया एक provide करो।

### **Plain Fields** (सब देख सकते हो)
```
✅ Twilio FROM Number - दिखेगा (internal use के लिए)
✅ WhatsApp Phone Number ID - दिखेगा (unique identifier)
✅ Verify Token - दिखेगा (webhook verification के लिए)
```

---

## 🔄 **Update करना**

### **कोई field बदलना?**

बस नया value भरो और save करो:

```
Old: Auth Token: abc123...
New: Auth Token: xyz789...
→ SAVE → ✅ Updated
```

**Note:** खाली field छोड़ दो तो update नहीं होगा (safe है)

---

## 🗑️ **Clear करना (Remove करना)**

### **पूरी channel delete करनी है?**

**Bottom में checkbox करो:**
```
☐ Clear Twilio Settings?    → Check करो → SAVE
☐ Clear WhatsApp Settings?  → Check करो → SAVE
```

✅ सब credentials delete हो जाएंगे

---

## 🧪 **Testing**

### **Twilio Test करो:**

```bash
# Dashboard से click-to-call करो किसी lead को
Lead → Call Button → Phone ring होना चाहिए
```

### **WhatsApp Test करो:**

```bash
# Meta Test Number से message भेजो
तुम्हारा WhatsApp Bot
→ में message आएगा
→ Auto reply जाएगा
```

---

## ⚡ **Webhook URLs**

### **जो Meta/Twilio को बताना होगा:**

| Channel | Webhook URL |
|---------|------------|
| **WhatsApp** | `https://yourdomain.com/api/whatsapp/webhook` |
| **Twilio** | Auto-configured in your Phone Number settings |

---

## 🆘 **Troubleshooting**

| Problem | Solution |
|---------|----------|
| **Messages नहीं आ रहे** | Verify Token check करो Meta में |
| **Token expired error** | नया Access Token generate करो Meta से |
| **Calls नहीं आ रहे** | Twilio से number verified है? |
| **"Already in use" error** | कोई दूसरा tenant वही number use कर रहा है |

---

## 📞 **Customer Support**

किसी problem के लिए:

1. **Dashboard में जाओ:** Settings → Channels
2. **Last saved time दिखेगा** - issue age पता चल सकता है
3. **Logs check करो** (Admin Panel)
4. **Contact support** with screenshot

---

## 🎯 **What Each Field Does**

### **Twilio:**
- **Account SID:** तुम्हारे Twilio account को identify करने के लिए
- **Auth Token:** authentication (password जैसा)
- **FROM Number:** जो number display होगा calls में

### **WhatsApp:**
- **Phone Number ID:** तुम्हारा official WhatsApp business number
- **Access Token:** API authorization के लिए
- **Verify Token:** webhook verification के लिए (secure communication)
- **App Secret:** webhook payload signature verify करने के लिए

---

## 📝 **Notes**

- ✅ Keys तुम्हारे अपने Twilio/Meta account में रहेंगी
- ✅ Hum सिर्फ database में encrypt करके store करेंगे
- ✅ Auto-managed है - updates manual हैं
- ✅ Multi-tenant safe - दूसरे को access नहीं मिलेगा
- ⚠️ If keys work नहीं कर रहे, check करो Meta/Twilio console में

---

## 🚀 **Next Steps**

1. ✅ Keys gather करो
2. ✅ Dashboard में भरो
3. ✅ Test करो
4. ✅ Start using!

**Ready?** अब leads को messages/calls भेज सकते हो! 🎉

---

**Last Updated:** April 12, 2026
