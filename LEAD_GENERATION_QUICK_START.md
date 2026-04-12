# 🚀 Lead Generation Quick Start Guide

**Date:** April 12, 2026  
**Status:** Ready for PHP Setup

---

## ⚡ Setup होने के बाद 5 मिनट में Leads Generate करो

### **Step 1: PHP Install करो** (जब तुम notify करो)
```powershell
# अगर extract हो चुका है:
cd D:\Lead-Genration
```

---

### **Step 2: Project Initialize करो** (5 min)

```powershell
# Dependencies install करो
php composer.phar install

# Database setup करो
php artisan key:generate

# Database migrations चलाओ
php artisan migrate --seed

# Frontend build करो
npm run build
```

---

### **Step 3: Server Start करो**

```powershell
# Terminal 1: Laravel server
php artisan serve

# Terminal 2: Frontend server (नया terminal खोलो)
npm run dev
```

✅ **Server ready! Open करो:** `http://localhost:8000`

---

## 📝 **Lead Generation का Flow**

### **Method 1: Manual Add करो (1 lead = 2 min)**
```
1. Dashboard में जाओ
2. Leads section खोलो
3. "Add Lead" button दबाओ
4. Details भरो:
   - Name
   - Email
   - Phone
   - Company
   - Job Title
5. Save करो
6. Lead automatic score होगा
```

### **Method 2: CSV Import करो (100 leads = 5 min)**
```
1. CSV file तैयार करो:
   name, email, phone, company, job_title
   John Doe, john@example.com, +919876543210, Acme Corp, CEO
   Jane Smith, jane@example.com, +919876543211, Tech Corp, CTO
   
2. Leads → Import
3. CSV select करो
4. Upload करो
5. Done! 100 leads auto add हो जाएंगे
```

### **Method 3: API से Add करो (Programmatic)**
```bash
curl -X POST http://localhost:8000/api/v1/leads \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "+919876543210",
    "company": "Acme Corp",
    "job_title": "CEO",
    "source": "api"
  }'
```

---

## 🎯 **पहले दिन की Strategy**

### **Morning (1-2 hours)**
```
1. Server setup करो ✅
2. First 5 leads manually add करो ✅
3. Lead scoring देखो ✅
```

### **Afternoon (1-2 hours)**
```
4. 50-100 leads CSV से import करो ✅
5. Leads को pipeline में organize करो ✅
6. Tags और filters setup करो ✅
```

### **Evening (1-2 hours)**
```
7. Email account connect करो (Gmail/Outlook) ✅
8. First campaign create करो ✅
9. 10-20 leads को campaign में add करो ✅
```

---

## 🏆 **First Week Results**

```
Day 1:  Setup + 50-100 leads
Day 2:  First campaign launched
Day 3:  Scoring + Automation rules
Day 4:  Email tracking started
Day 5:  Analytics देखने लगेंगे
```

---

## 📊 **Dashboard Features**

जब server start होगा, तुम्हें दिखेगा:

```
✅ Lead Count (कितने leads हैं)
✅ Lead Scores (Prioritized leads)
✅ Pipeline View (Dev - Qualified - Converted)
✅ Recent Activities (सब activity)
✅ Campaign Performance (agar campaigns चल रहे हों)
✅ Analytics Charts (Lead distribution)
```

---

## 🔧 **First 10 Leads Add करने का Fast Way**

```powershell
# Database mein directly insert करो (Advanced)
php artisan tinker

> $lead = new App\Models\Lead();
> $lead->name = "John Doe";
> $lead->email = "john@example.com";
> $lead->company = "Tech Corp";
> $lead->phone = "+919876543210";
> $lead->tenant_id = 1;
> $lead->save();

# Output: ✓ Lead created!
```

---

## 💡 **Pro Tips**

1. **Scoring System:** हर lead को automatic score मिलेगा (0-100)
2. **Pipeline:** Lead automatically track होगा pipeline में
3. **Tags:** अपनी categories के लिए tags use करो
4. **Filters:** "High Score" या "Qualified" leads के लिए saved filters बनाओ
5. **Exports:** Anytime leads को export करो CSV में

---

## 📞 **जब PHP Install हो जाए:**

1. मुझे **"PHP Ready"** message दो ✅
2. मैं सब commands automate कर दूँगा ✅
3. तुम सीधे dashboard में जाओ ✅
4. Leads generate करना शुरू करो ✅

---

**Ready? PHP download करो, फिर बताना!** 🚀
