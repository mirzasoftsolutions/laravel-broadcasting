# Real-Time Notification System (Laravel 12 + Reverb + Redis Queue)

This project is a fully functional **Real-Time Notification System** built using:
- **Laravel 12**
- **Laravel Reverb WebSockets**
- **Redis Queue (Memurai on Windows)**
- **Laravel Echo (Frontend Listener)**

It demonstrates how to build real-time communication features such as:
- Instant messaging
- Live notifications
- Chat systems
- Event-driven updates

Messages are **stored → queued → processed → broadcast** to all connected clients in real-time.

---

##  Features

###  1. Message API  
- Endpoint: `POST /api/messages`
- Inputs:
  - `sender_id`
  - `message`
- Stores message into DB
- Dispatches message for background processing

###  2. Queue Processing (Redis)
- Uses Redis (Memurai) as the queue driver
- Background job:
  - Sanitizes message (can be extended)
  - Adds metadata (timestamp, sender)
  - Broadcasts `MessageReceived` event after processing

###  3. Real-Time WebSocket Broadcasting (Reverb)
- Uses Laravel Reverb (built-in WebSockets from Laravel 11+)
- Messages broadcast to **public channel:** `messages`
- All connected clients instantly receive updates

###  4. Frontend Real-Time Client
A simple HTML+JavaScript client:
- Connects to Reverb WebSocket
- Displays incoming messages live
- Sends messages via API

###  5. Database
`messages` table with fields:
- id  
- sender_id  
- message  
- created_at, updated_at  

---

##  Tech Stack

| Component | Technology |
|----------|------------|
| Backend | Laravel 12 |
| WebSockets | Laravel Reverb |
| Queue | Redis / Memurai |
| Frontend Listener | Laravel Echo |
| Database | MySQL / MariaDB / SQLite |

---

##  Installation & Setup

### 1. Clone the project
```bash
git clone https://github.com/mirzasoftsolutions/laravel-broadcasting.git
# cd YOUR_REPO
