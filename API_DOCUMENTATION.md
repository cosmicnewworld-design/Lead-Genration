# 📡 Lead Generation API Documentation

**Base URL:** `http://localhost:8000/api/v1`  
**Authentication:** Sanctum Bearer Token

---

## 🔑 Authentication

All API requests require a Bearer token in the header:

```
Authorization: Bearer YOUR_TOKEN_HERE
```

---

## 👥 Leads Endpoints

### **1. Get All Leads**
```http
GET /leads
```

**Query Parameters:**
```
?page=1
&per_page=15
&status=active
&score_min=50
&score_max=100
&pipeline_stage_id=1
&sort=score
&order=desc
```

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "phone": "+919876543210",
      "company": "Tech Corp",
      "job_title": "CEO",
      "score": 85,
      "status": "active",
      "pipeline_stage_id": 2,
      "created_at": "2026-04-12T10:00:00Z"
    }
  ],
  "pagination": {
    "total": 150,
    "per_page": 15,
    "current_page": 1,
    "total_pages": 10
  }
}
```

---

### **2. Create Lead**
```http
POST /leads
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "phone": "+919876543210",
  "company": "Tech Corp",
  "job_title": "CEO",
  "website": "https://techcorp.com",
  "status": "active",
  "pipeline_stage_id": 1
}
```

**Response:**
```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@example.com",
  "score": 0,
  "created_at": "2026-04-12T10:00:00Z"
}
```

---

### **3. Get Single Lead**
```http
GET /leads/{id}
```

**Response:**
```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@example.com",
  "phone": "+919876543210",
  "company": "Tech Corp",
  "job_title": "CEO",
  "website": "https://techcorp.com",
  "score": 85,
  "status": "active",
  "pipeline_stage_id": 2,
  "notes": "High potential customer",
  "activities": [
    {
      "type": "email_opened",
      "description": "Opened email: Campaign Q2",
      "created_at": "2026-04-12T09:30:00Z"
    }
  ],
  "created_at": "2026-04-12T10:00:00Z",
  "updated_at": "2026-04-12T14:30:00Z"
}
```

---

### **4. Update Lead**
```http
PUT /leads/{id}
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john.doe@newcompany.com",
  "pipeline_stage_id": 3,
  "status": "qualified"
}
```

---

### **5. Delete Lead**
```http
DELETE /leads/{id}
```

**Response:**
```json
{
  "message": "Lead deleted successfully"
}
```

---

## 📧 Campaigns Endpoints

### **1. Get All Campaigns**
```http
GET /campaigns
```

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Q2 2026 Campaign",
      "description": "Spring campaign",
      "status": "active",
      "leads_count": 150,
      "emails_sent": 145,
      "opens": 67,
      "clicks": 23,
      "created_at": "2026-04-12T10:00:00Z"
    }
  ]
}
```

---

### **2. Create Campaign**
```http
POST /campaigns
Content-Type: application/json

{
  "name": "Q2 2026 Campaign",
  "description": "Spring campaign",
  "status": "draft"
}
```

---

### **3. Start Campaign**
```http
POST /campaigns/{id}/start
```

---

### **4. Pause Campaign**
```http
POST /campaigns/{id}/pause
```

---

## 📊 Analytics Endpoints

### **1. Lead Analytics**
```http
GET /analytics/leads
```

**Response:**
```json
{
  "total_leads": 500,
  "by_status": {
    "active": 300,
    "qualified": 150,
    "converted": 50
  },
  "by_pipeline_stage": {
    "prospect": 100,
    "qualified": 200,
    "negotiation": 150,
    "converted": 50
  },
  "average_score": 72,
  "new_this_week": 45
}
```

---

### **2. Campaign Analytics**
```http
GET /analytics/campaigns
```

**Response:**
```json
{
  "total_campaigns": 5,
  "active_campaigns": 2,
  "total_emails_sent": 5000,
  "total_opens": 2150,
  "open_rate": 0.43,
  "click_rate": 0.12,
  "reply_rate": 0.08
}
```

---

## 🏷️ Tags Endpoints

### **1. Get All Tags**
```http
GET /leads/tags
```

---

### **2. Add Tag to Lead**
```http
POST /leads/{id}/tags
Content-Type: application/json

{
  "tag": "VIP Customer"
}
```

---

### **3. Remove Tag from Lead**
```http
DELETE /leads/{id}/tags/{tag}
```

---

## 🔔 Webhook Events

Subscribe to events:

- `lead.created` - New lead created
- `lead.updated` - Lead updated
- `lead.scored` - Lead score changed
- `email.sent` - Email sent to lead
- `email.opened` - Lead opened email
- `email.clicked` - Lead clicked link in email
- `email.replied` - Lead replied to email
- `campaign.started` - Campaign started
- `campaign.completed` - Campaign completed

---

## ❌ Error Responses

```json
{
  "error": "Invalid request",
  "message": "The given data was invalid",
  "status": 422,
  "errors": {
    "email": ["The email field is required"]
  }
}
```

---

## 📝 Common HTTP Status Codes

| Code | Meaning |
|------|---------|
| 200 | OK |
| 201 | Created |
| 400 | Bad Request |
| 401 | Unauthorized |
| 404 | Not Found |
| 422 | Validation Error |
| 500 | Server Error |

---

## 🧪 Example cURL Commands

### **Get All Leads**
```bash
curl -X GET http://localhost:8000/api/v1/leads \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

### **Create Lead**
```bash
curl -X POST http://localhost:8000/api/v1/leads \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "+919876543210",
    "company": "Tech Corp",
    "job_title": "CEO"
  }'
```

### **Update Lead Pipeline**
```bash
curl -X PUT http://localhost:8000/api/v1/leads/1 \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "pipeline_stage_id": 3
  }'
```

---

## 🚀 Rate Limiting

- 100 requests per minute per API token
- After limit: HTTP 429 response

---

**Last Updated:** April 12, 2026
