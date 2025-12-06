<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laravel Reverb — Native WebSocket Client</title>
    <style>
        #sendForm {
    display: flex;
    gap: 8px;
    align-items: center;
    margin-top: 12px;
}
#chatbox{
    width: 500px;
    margin: auto;
    font-family: Arial, sans-serif;
}
#sendForm input[type="number"] {
    width: 80px;
    padding: 10px 14px;
    border: 1px solid #ccc;
    border-radius: 20px;
    font-size: 14px;
    outline: none;
    transition: 0.25s border, 0.25s box-shadow, 0.25s background;
   
}

#sendForm input[type="text"] {
    flex: 1; /* makes message box stretch like a chat */
     padding: 10px 14px;
    border: 1px solid #ccc;
    border-radius: 20px;
    font-size: 14px;
    outline: none;
    transition: 0.25s border, 0.25s box-shadow, 0.25s background;
}

#sendForm input:focus {
    border-color: #4A90E2;
    box-shadow: 0 0 4px rgba(74, 144, 226, .4);
    background: #fff;
}

/* SEND BUTTON */
#sendForm button {
    padding: 10px 18px;
    border: none;
    border-radius: 20px;
    background: #4A90E2;
    color: white;
    font-size: 14px;
    cursor: pointer;
    transition: 0.25s background, 0.25s transform;
}

#sendForm button:hover {
    background: #357ABD;
    transform: translateY(-1px);
}

#sendForm button:active {
    transform: translateY(0);
}

/* CHAT MESSAGES STYLING */
.msg {
    background: #eaf3ff;
    border-left: 4px solid #4A90E2;
    padding: 8px 10px;
    border-radius: 6px;
    margin-bottom: 10px;
    animation: fadein 0.2s ease-in;
}

@keyframes fadein {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}
    </style>
</head>
<body>
    <div id="chatbox">
        <h2>Realtime Messages (Native WebSocket)</h2>

    <div id="messages"></div>

    <form id="sendForm" style="margin-top:12px;">
        <input id="sender_id" type="number" placeholder="sender_id" value="1" required />
        <input id="message" type="text" placeholder="message" required style="width:360px" />
        <button type="submit">Send</button>
    </form>
    </div>

<script>
(function() {
    // Build WebSocket URL using REVERB env-like settings; change host & port if needed
    const host = location.hostname === 'localhost' ? '127.0.0.1' : location.hostname;
    const wsHost = '{{ config("reverb.host", env("REVERB_HOST", "127.0.0.1")) }}';
    const wsPort = '{{ config("reverb.port", env("REVERB_PORT", 8080)) }}';

    // Reverb speaks Pusher protocol; we must connect to the app endpoint and then subscribe
    const appKey = '{{ env("REVERB_APP_KEY", "local") }}';
    const wsUrl = `ws://${wsHost}:${wsPort}/app/${appKey}?client=js&version=1.0`;

    const socket = new WebSocket(wsUrl);

    socket.addEventListener('open', () => {
        console.log('Reverb WS connected:', wsUrl);

        // Subscribe to public channel 'messages'
        socket.send(JSON.stringify({
            event: "pusher:subscribe",
            data: { channel: "messages" }
        }));
    });

    socket.addEventListener('message', (evt) => {
        try {
            const payload = JSON.parse(evt.data);
            // handle all messages; the Pusher protocol wraps 'event' and 'data'
            if (!payload.event) return;

            // Our event name is 'message.received'
            if (payload.event === 'message.received' || payload.event === 'App\\Events\\MessageReceived') {
                // payload.data may be stringified JSON — try decode
                let data = payload.data;
                if (typeof data === 'string') {
                    try { data = JSON.parse(data); } catch(e) {}
                }
                const d = data;
                const el = document.getElementById('messages');
                const html = `<div class="msg"><strong>#${d.id}</strong> — <em>from ${d.sender_id}</em><div>${d.message}</div><small>${d.created_at ?? ''}</small></div>`;
                el.insertAdjacentHTML('beforeend', html);
                el.scrollTop = el.scrollHeight;
            }

            // Optional: handle pusher:subscription_succeeded, pusher:error, etc.
            if (payload.event && payload.event.startsWith('pusher:')) {
                console.log('pusher protocol event:', payload.event, payload.data);
            }
        } catch (err) {
            console.error('Invalid WS message', err, evt.data);
        }
    });

    socket.addEventListener('close', () => {
        console.log('WebSocket closed');
    });

    // Sending message via API
    document.getElementById('sendForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const sender_id = document.getElementById('sender_id').value;
        const message = document.getElementById('message').value;

        try {
            const res = await fetch('api/messages', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ sender_id: Number(sender_id), message })
            });

            const data = await res.json();
            if (!res.ok) {
                alert('Error sending: ' + (data.message || JSON.stringify(data)));
                return;
            }
            document.getElementById('message').value = '';
        } catch (err) {
            console.error(err);
            alert('Failed to send message (network). Make sure the app server is running.');
        }
    });

})();
</script>

</body>
</html>
