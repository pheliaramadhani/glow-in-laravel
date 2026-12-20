@extends('layouts.app')
@section('title', 'Messages')
@section('no_rightbar', true)

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/CSS/chat.css') }}">
@endpush

@section('content')
    <section class="messages-list-panel">
        <div class="main-header">
            <label for="menu-toggle" class="menu-toggle-btn" aria-label="Buka Menu">
                <i class="fas fa-bars"></i>
            </label>
            <a href="{{ route('home') }}" class="back-btn" aria-label="Kembali"><i class="fa-solid fa-arrow-left"></i></a>
            <h1 class="panel-title">Messages</h1>
        </div>
        <div class="search-bar">
            <input type="text" id="chat-search-input" placeholder="Search chats...">
        </div>

        <div class="chat-list" id="chat-list-container">
            <p class="empty-state">Belum ada percakapan</p>
        </div>
    </section>

    <section class="chat-view-panel">
        <header class="chat-header" id="chat-header-container" style="display: none;">
            <button class="back-to-chats" type="button" onclick="closeChat()" aria-label="Kembali ke daftar chat"><i class="fas fa-arrow-left"></i></button>
            <div class="avatar online" id="chat-header-avatar"></div>
            <div class="chat-header-info">
                <div class="chat-name" id="chat-header-name">User</div>
                <div class="status">Online</div>
            </div>
        </header>

        <div class="conversation-area" id="conversation-area">
            <p class="empty-state chat-empty-text">Choose contact and start talking</p>
        </div>

        <div class="message-input-area" id="message-input-area" style="display: none;">
            <input type="text" id="chat-input" placeholder="Type your message here..." onkeypress="handleEnter(event)">
            <button class="send-button" id="send-btn" onclick="sendMessage()"><i class="fa-regular fa-paper-plane"></i></button>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const currentUserId = @json(auth()->id());
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const chatBase = @json(url('/chat'));
    const contactsUrl = @json(route('chat.contacts'));
    const initialChatUserId = @json($activeUser->id ?? null);
    const defaultAvatar = 'https://ui-avatars.com/api/?name=User&background=ff6b00&color=ffffff';

    let activeChatUser = null;
    let activeChatName = '';
    let activeChatAvatar = '';
    let allContacts = [];

    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
    const safeAvatar = value => value ? String(value) : defaultAvatar;

    function setAvatarBackground(element, value) {
        element.style.backgroundImage = `url("${encodeURI(safeAvatar(value))}")`;
        element.style.backgroundSize = 'cover';
    }

    function loadChatList() {
        fetch(contactsUrl, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => {
            if (!res.ok) throw new Error('Gagal memuat daftar chat.');
            return res.json();
        })
        .then(data => {
            const container = document.getElementById('chat-list-container');
            if (data.error || !Array.isArray(data) || data.length === 0) {
                container.innerHTML = '<p class="empty-state">Belum ada kontak</p>';
                return;
            }
            allContacts = data;
            renderChatList(data);

            const requestedUserId = Number(initialChatUserId || new URLSearchParams(window.location.search).get('user_id'));
            const requestedContact = data.find(user => Number(user.id) === requestedUserId);
            if (requestedContact) {
                openChat(Number(requestedContact.id), requestedContact.name || requestedContact.username, safeAvatar(requestedContact.profile_pic));
            }
        })
        .catch(error => {
            console.error(error);
            document.getElementById('chat-list-container').innerHTML = '<p class="empty-state">Gagal memuat daftar chat</p>';
        });
    }

    function renderChatList(data) {
        const container = document.getElementById('chat-list-container');
        if (!Array.isArray(data) || data.length === 0) {
            container.innerHTML = '<p class="empty-state">Belum ada kontak</p>';
            return;
        }
        container.innerHTML = '';
        data.forEach(user => {
            const displayName = user.name || user.username;
            const avatar = safeAvatar(user.profile_pic);
            const targetId = Number(user.id);
            const item = document.createElement('div');
            item.className = 'chat-item' + (activeChatUser === targetId ? ' selected' : '');
            item.id = `chat-item-${targetId}`;
            item.innerHTML = `
                <div class="avatar"></div>
                <div class="chat-info">
                    <div class="chat-name">${escapeHtml(displayName)}</div>
                    <div class="chat-preview">${Number(user.is_booking_contact) === 1 ? 'Booking konsultasi · ' : ''}@${escapeHtml(user.username)}</div>
                </div>`;
            setAvatarBackground(item.querySelector('.avatar'), avatar);
            item.addEventListener('click', () => openChat(targetId, displayName, avatar));
            container.appendChild(item);
        });
    }

    function openChat(userId, userName, userAvatar) {
        activeChatUser = userId;
        activeChatName = userName;
        activeChatAvatar = userAvatar;
        document.querySelector('.main-content').classList.add('chat-open');

        document.getElementById('chat-header-container').style.display = 'flex';
        document.getElementById('message-input-area').style.display = 'flex';
        document.getElementById('chat-header-name').innerText = userName;
        setAvatarBackground(document.getElementById('chat-header-avatar'), userAvatar);

        document.querySelectorAll('.chat-item').forEach(item => {
            item.classList.remove('selected');
        });
        const activeItem = document.getElementById(`chat-item-${userId}`);
        if (activeItem) activeItem.classList.add('selected');

        loadMessages();
    }

    function closeChat() {
        document.querySelector('.main-content').classList.remove('chat-open');
        activeChatUser = null;
        document.getElementById('chat-header-container').style.display = 'none';
        document.getElementById('message-input-area').style.display = 'none';
        document.getElementById('conversation-area').innerHTML = '<p class="empty-state chat-empty-text">Choose contact and start talking</p>';
        document.querySelectorAll('.chat-item').forEach(item => item.classList.remove('selected'));
        const url = new URL(window.location.href);
        url.searchParams.delete('user_id');
        window.history.replaceState({}, '', url);
    }

    function loadMessages() {
        if (!activeChatUser) return;
        fetch(`${chatBase}/${activeChatUser}/messages`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            const conversationArea = document.getElementById('conversation-area');
            if (data.error || !Array.isArray(data) || data.length === 0) {
                conversationArea.innerHTML = '<p class="empty-state">Belum ada pesan. Mulai percakapan sekarang!</p>';
                return;
            }
            conversationArea.innerHTML = '';
            data.forEach(msg => {
                const isOutgoing = String(msg.sender_id) === String(currentUserId);
                const time = new Date(msg.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                if (isOutgoing) {
                    conversationArea.innerHTML += `
                    <div class="message outgoing">
                        <p>${escapeHtml(msg.message)}</p>
                        <div class="time">${time}</div>
                    </div>`;
                } else {
                    conversationArea.innerHTML += `
                    <div class="message incoming">
                        <div class="avatar-message" style="background-image: url('${encodeURI(activeChatAvatar)}'); background-size: cover;"></div>
                        <div class="d-flex">
                          <p>${escapeHtml(msg.message)}</p>
                          <div class="time">${time}</div>
                        </div>
                    </div>`;
                }
            });
            conversationArea.scrollTop = conversationArea.scrollHeight;
        });
    }

    function handleEnter(e) {
        if (e.key === 'Enter') sendMessage();
    }

    function sendMessage() {
        const input = document.getElementById('chat-input');
        const text = input.value.trim();
        if (!text || !activeChatUser) return;

        input.value = '';
        input.focus();

        fetch(`${chatBase}/${activeChatUser}`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                message: text
            })
        })
        .then(res => res.json())
        .then(() => {
            loadMessages();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('chat-search-input');
        if (searchInput) {
            searchInput.addEventListener('input', function (e) {
                const term = e.target.value.trim().toLowerCase();
                const filtered = !term ? allContacts : allContacts.filter(user => {
                    const name = (user.name || '').toLowerCase();
                    const username = (user.username || '').toLowerCase();
                    return name.includes(term) || username.includes(term);
                });
                renderChatList(filtered);
            });
        }
        loadChatList();
    });
</script>
@endpush
