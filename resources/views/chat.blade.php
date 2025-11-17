<!DOCTYPE html>
<html>
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-id" content="{{ auth()->id() }}">
    <title>Chat</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    body { background: #f0f2f5; }
    .container { display: flex; height: 100vh; padding-top: 20px; }
    .user-list { width: 250px; background: #fff; border-right: 1px solid #ddd; padding: 10px; overflow-y: auto; }
    .user-item { padding: 10px; border-bottom: 1px solid #ddd; cursor: pointer; }
    .user-item:hover { background: #e4e6eb; }

    .chat-container { flex-grow: 1; display: flex; flex-direction: column; background: #fff; border-radius: 8px; }
    .chat-header { background: #1877f2; color: #fff; padding: 10px; font-size: 16px; }
    .chat-box { padding: 20px; flex-grow: 1; overflow-y: auto; background: #f7f7f7; }

    .message { max-width: 70%; padding: 10px; border-radius: 15px; margin-bottom: 10px; display: inline-block; clear: both; }
    .sent { background: #1877f2; color: #fff; float: right; }
    .received { background: #e4e6eb; float: left; }

    .input-area { padding: 10px; display: flex; border-top: 1px solid #ddd; }
    input { flex-grow: 1; border: 1px solid #ddd; border-radius: 20px; padding: 10px; }
    button { margin-left: 10px; background: #1877f2; color: white; border: none; padding: 10px 15px; border-radius: 20px; }
</style>

</head>
<body>

<h1 class="text-center">{{ auth()->user()->name }}</h1>

<div class="container">
    <div class="user-list">
        <h5>Users</h5>
        <ul id="user-list"></ul>
    </div>

    <div class="chat-container">
        <div id="chat-header">Select a user</div>
        <div id="chat-box" class="chat-box"></div>

        <div class="input-area">
            <input id="message-input" type="text" placeholder="Type a message...">
            <button id="send-button">Send</button>
        </div>
    </div>
</div>

<!-- Realtime: Echo + Pusher -->
<script src="https://js.pusher.com/7.2/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.11.2/dist/echo.iife.js"></script>

<script>
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const authId = document.querySelector('meta[name="user-id"]').getAttribute('content');

    window.Pusher = Pusher;

    window.Echo = new Echo({
        broadcaster: "pusher",
        key: "{{ env('PUSHER_APP_KEY') }}",
        cluster: "{{ env('PUSHER_APP_CLUSTER') }}",
        forceTLS: true,
        auth: {
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        }
    });


    // =====================================
    // 🔥 LISTEN TO PRIVATE CHANNEL
    // =====================================
    window.Echo.private("chat." + authId)
        .listen(".MessageSent", (event) => {
            appendMessage(event.message.message, "received");
        });

    // =====================================
    // Load Users
    // =====================================
    let activeUserId = null;

    function loadUsers() {
        fetch('/users')
            .then(res => res.json())
            .then(users => {
                let ul = document.getElementById("user-list");
                ul.innerHTML = "";

                users.forEach(user => {
                    if (user.id == authId) return;

                    let li = document.createElement("li");
                    li.classList.add("user-item");
                    li.textContent = user.name;
                    li.dataset.id = user.id;

                    li.onclick = () => {
                        activeUserId = user.id;
                        document.getElementById("chat-header").innerHTML = "Chat with " + user.name;
                        document.getElementById("chat-box").innerHTML = "";

                        // Load chat history
                        fetch(`/messages/${user.id}`)
                            .then(res => res.json())
                            .then(messages => {
                                messages.forEach(msg => {
                                    appendMessage(
                                        msg.message,
                                        msg.sender_id == authId ? "sent" : "received"
                                    );
                                });
                            });
                    };

                    ul.appendChild(li);
                });
            });
    }

    // =====================================
    // Append Message to Chat UI
    // =====================================
    function appendMessage(text, type) {
        const box = document.getElementById("chat-box");

        const div = document.createElement("div");
        div.className = "message " + (type === "sent" ? "sent" : "received");
        div.textContent = text;

        box.appendChild(div);
        box.scrollTop = box.scrollHeight;
    }

    // =====================================
    // Send Message
    // =====================================
    document.getElementById("send-button").onclick = () => {
        let msg = document.getElementById("message-input").value.trim();
        if (!msg || !activeUserId) return;

        appendMessage(msg, "sent");
        document.getElementById("message-input").value = "";

        fetch("/store", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrf
            },
            body: JSON.stringify({
                receiver_id: activeUserId,
                message: msg
            })
        })
        .then(r => r.json())
        .then(d => console.log("Saved:", d));
    };

    window.onload = loadUsers;
</script>

</body>
</html>
