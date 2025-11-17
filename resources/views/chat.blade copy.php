<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-id" content="{{ auth()->id() }}">
    <title>Chat</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .chat-box {
            max-height: 500px;
            overflow-y: auto;
            border: 1px solid #ddd;
            padding: 10px;
        }
        .sent {
            text-align: right;
            background: #cfe2ff;
            padding: 6px;
            border-radius: 5px;
            margin: 5px 0;
        }
        .received {
            text-align: left;
            background: #e2e3e5;
            padding: 6px;
            border-radius: 5px;
            margin: 5px 0;
        }
    </style>
</head>

<body>
    <div class="container mt-4">
        <h2 class="text-center">{{ auth()->user()->name }}</h2>

        <div class="row mt-3">
            <div class="col-md-3">
                <ul>
                    @foreach($users as $user)
                        <li>
                            <a href="javascript:void(0);" class="user-item"
                               data-user-id="{{ $user->id }}"
                               data-user-name="{{ $user->name }}">
                               {{ $user->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="col-md-9">
                <div class="chat-box" id="chat-box"></div>

                <form id="chat-form" method="POST">
                    @csrf
                    <input type="hidden" id="receiver-id">

                    <div class="input-group mt-2">
                        <input type="text" id="message" class="form-control" placeholder="Type message...">
                        <button type="submit" class="btn btn-primary" id="sendMessageBtn">Send</button>

                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- Pusher + Echo -->
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.11.2/dist/echo.iife.js"></script>

      <script>
    const authId = document.querySelector('meta[name="user-id"]').content;

    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: "pusher",
        key: "{{ env('PUSHER_APP_KEY') }}",
        cluster: "{{ env('PUSHER_APP_CLUSTER') }}",
        forceTLS: true,
    });

    // RECEIVE MESSAGE
    window.Echo.private("chat." + authId)
    .listen(".MessageSent", (e) => {
        appendMessage(e.message.message, "received");
    });

    // LOAD CHAT MESSAGES
    document.querySelectorAll('.user-item').forEach(item => {
        item.onclick = async function () {

            const userId = this.dataset.userId;
            const userName = this.dataset.userName;

            document.getElementById("receiver-id").value = userId;

            const chatBox = document.getElementById("chat-box");
            chatBox.innerHTML = `<strong>Chatting with ${userName}</strong><hr>`;

            const response = await fetch(`/chat/messages/${userId}`);
            const messages = await response.json();

            messages.forEach(msg => {
                appendMessage(
                    msg.message,
                    msg.sender_id == authId ? "sent" : "received"
                );
            });
        };
    });

    // SEND MESSAGE (button + enter)
    const form = document.getElementById("chat-form");
    const input = document.getElementById("message");

    // FORM SUBMIT
    form.addEventListener("submit", async function (e) {
        e.preventDefault();

        const msg = input.value.trim();
        const receiverId = document.getElementById("receiver-id").value;

        if (!msg) return;

        appendMessage(msg, "sent");
        input.value = "";

        await fetch("{{ route('chat.store') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            },
            body: JSON.stringify({ receiver_id: receiverId, message: msg })
        });
    });

    // ENTER PRESS HANDLER (this is the key)
    input.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            form.requestSubmit();  // <-- THIS ALWAYS WORKS
        }
    });

    // APPEND MESSAGE
    function appendMessage(msg, type) {
        const chatBox = document.getElementById("chat-box");
        const div = document.createElement("div");
        div.className = type;
        div.textContent = msg;
        chatBox.appendChild(div);
        chatBox.scrollTop = chatBox.scrollHeight;
    }
</script>


</body>
</html>