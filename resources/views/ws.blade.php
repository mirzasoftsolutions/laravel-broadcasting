<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laravel Reverb — Native WebSocket Client</title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        #messages { border:1px solid #ddd; padding:10px; height:300px; width:600px; overflow:auto; }
        .msg { margin-bottom:8px; padding:6px; border-radius:4px; background:#f7f7f7; }
    </style>
</head>
<body>
    <h2>Realtime Messages (Native WebSocket)</h2>

    <div id="messages"></div>

    <form id="sendForm" style="margin-top:12px;">
        <input id="sender_id" type="number" placeholder="sender_id" value="1" required />
        <input id="message" type="text" placeholder="message" required style="width:360px" />
        <button type="submit">Send</button>
    </form>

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
