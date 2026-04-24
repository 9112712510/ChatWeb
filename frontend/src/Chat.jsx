import { useCallback, useEffect, useRef, useState } from "react";
import api from "./api";

const fileUrl = (path) =>
  `${String(api.defaults.baseURL).replace(/\/$/, "")}/${String(path).replace(/^\//, "")}`;

function initials(label) {
  if (!label || typeof label !== "string") return "?";
  const parts = label.trim().split(/\s+/).filter(Boolean);
  if (parts.length >= 2) {
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }
  return label.slice(0, 2).toUpperCase();
}

function Chat({ user, onLogout }) {
  const [users, setUsers] = useState([]);
  const [selectedUser, setSelectedUser] = useState(null);
  const [messages, setMessages] = useState([]);
  const [text, setText] = useState("");
  const [error, setError] = useState("");
  const [typers, setTypers] = useState([]);
  const typingTimeoutRef = useRef(null);
  const fileInputRef = useRef(null);

  const [chatMode, setChatMode] = useState("direct");
  const [groups, setGroups] = useState([]);
  const [selectedGroup, setSelectedGroup] = useState(null);
  const [groupMessages, setGroupMessages] = useState([]);
  const [newGroupName, setNewGroupName] = useState("");
  const [newGroupMemberIds, setNewGroupMemberIds] = useState([]);

  const fetchUsers = useCallback(async () => {
    try {
      const res = await api.get("/getUsers.php");
      setUsers(res.data.data.users);
      setError("");
    } catch (requestError) {
      setError(requestError?.response?.data?.message || "Failed to load users");
    }
  }, []);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      void fetchUsers();
    }, 0);
    return () => window.clearTimeout(timer);
  }, [fetchUsers]);

  useEffect(() => {
    const interval = window.setInterval(() => {
      void fetchUsers();
    }, 8000);
    return () => window.clearInterval(interval);
  }, [fetchUsers]);

  const fetchMessages = useCallback(
    async (targetUser = selectedUser) => {
      if (!targetUser) return;

      try {
        const res = await api.get(`/getMessages.php?receiver_id=${targetUser.id}`);
        setMessages(res.data.data.messages);
        setError("");
      } catch (requestError) {
        setError(requestError?.response?.data?.message || "Failed to load messages");
      }
    },
    [selectedUser]
  );

  const fetchGroups = useCallback(async () => {
    try {
      const res = await api.get("/getGroups.php");
      setGroups(res.data.data.groups);
      setError("");
    } catch (requestError) {
      setError(requestError?.response?.data?.message || "Failed to load groups");
    }
  }, []);

  const fetchGroupMessages = useCallback(
    async (group = selectedGroup) => {
      if (!group) return;
      try {
        const res = await api.get(`/getGroupMessages.php?group_id=${group.id}`);
        setGroupMessages(res.data.data.messages);
        setError("");
      } catch (requestError) {
        setError(requestError?.response?.data?.message || "Failed to load group messages");
      }
    },
    [selectedGroup]
  );

  useEffect(() => {
    if (chatMode !== "group") return;
    void fetchGroups();
    const interval = window.setInterval(() => {
      void fetchGroups();
    }, 10000);
    return () => window.clearInterval(interval);
  }, [chatMode, fetchGroups]);

  useEffect(() => {
    if (chatMode !== "group" || !selectedGroup) return;
    const interval = setInterval(() => fetchGroupMessages(selectedGroup), 1500);
    return () => clearInterval(interval);
  }, [chatMode, selectedGroup, fetchGroupMessages]);

  useEffect(() => {
    if (chatMode !== "direct" || !selectedUser) return;

    const interval = setInterval(() => fetchMessages(selectedUser), 1000);

    return () => clearInterval(interval);
  }, [chatMode, selectedUser, fetchMessages]);

  useEffect(() => {
    const interval = setInterval(async () => {
      if (chatMode !== "direct" || !selectedUser) {
        setTypers([]);
        return;
      }

      try {
        const res = await api.get(`/typing.php?receiver_id=${user.id}`);
        const allTypers = res.data?.data?.typers || [];
        setTypers(allTypers.filter((t) => t.id === selectedUser.id));
      } catch {
        // best-effort indicator, ignore transient errors
      }
    }, 1000);

    return () => clearInterval(interval);
  }, [chatMode, selectedUser, user.id]);

  const sendMessage = async () => {
    if (chatMode !== "direct") return;
    const message = text.trim();
    if (!selectedUser || message === "") return;

    try {
      await api.post("/sendMessage.php", {
        receiver_id: selectedUser.id,
        message,
        message_type: "text",
      });
      await api.post("/typing.php", {
        receiver_id: selectedUser.id,
        is_typing: false,
      });
      setText("");
      fetchMessages();
    } catch (requestError) {
      setError(requestError?.response?.data?.message || "Failed to send message");
    }
  };

  const sendGroupMessage = async () => {
    if (chatMode !== "group") return;
    const message = text.trim();
    if (!selectedGroup || message === "") return;

    try {
      await api.post("/sendGroupMessage.php", {
        group_id: selectedGroup.id,
        message,
        message_type: "text",
      });
      setText("");
      fetchGroupMessages();
    } catch (requestError) {
      setError(requestError?.response?.data?.message || "Failed to send group message");
    }
  };

  const handleCreateGroup = async () => {
    const name = newGroupName.trim();
    if (name === "") {
      setError("Enter a group name");
      return;
    }
    if (newGroupMemberIds.length === 0) {
      setError("Pick at least one member");
      return;
    }
    try {
      await api.post("/createGroup.php", {
        name,
        member_ids: [...newGroupMemberIds, user.id],
      });
      setNewGroupName("");
      setNewGroupMemberIds([]);
      setError("");
      void fetchGroups();
    } catch (requestError) {
      setError(requestError?.response?.data?.message || "Failed to create group");
    }
  };

  const toggleNewGroupMember = (id) => {
    setNewGroupMemberIds((prev) =>
      prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]
    );
  };

  const goDirect = () => {
    setChatMode("direct");
    setSelectedGroup(null);
    setGroupMessages([]);
  };

  const goGroup = () => {
    setChatMode("group");
    setSelectedUser(null);
    setMessages([]);
    setTypers([]);
  };

  const formatTime = (dateTime) =>
    new Date(dateTime).toLocaleTimeString([], {
      hour: "2-digit",
      minute: "2-digit",
    });

  const setTypingState = async (isTyping) => {
    if (chatMode !== "direct" || !selectedUser) return;
    try {
      await api.post("/typing.php", {
        receiver_id: selectedUser.id,
        is_typing: isTyping,
      });
    } catch {
      // ignore typing errors
    }
  };

  const uploadAndSendFile = async (file) => {
    if (!file) return;

    if (chatMode === "group") {
      if (!selectedGroup) return;
      try {
        const formData = new FormData();
        formData.append("file", file);

        const uploadRes = await api.post("/uploadFile.php", formData);
        const meta = uploadRes.data.data;
        const caption = text.trim() || meta.file_name;

        await api.post("/sendGroupMessage.php", {
          group_id: selectedGroup.id,
          message: caption,
          message_type: "file",
          file_name: meta.file_name,
          file_path: meta.file_path,
          file_mime: meta.file_mime,
          file_size: meta.file_size,
        });

        setText("");
        fetchGroupMessages(selectedGroup);
        if (fileInputRef.current) {
          fileInputRef.current.value = "";
        }
      } catch (requestError) {
        setError(requestError?.response?.data?.message || "Failed to upload file");
      }
      return;
    }

    if (!selectedUser) return;

    try {
      const formData = new FormData();
      formData.append("file", file);

      const uploadRes = await api.post("/uploadFile.php", formData);
      const meta = uploadRes.data.data;
      const caption = text.trim() || meta.file_name;

      await api.post("/sendMessage.php", {
        receiver_id: selectedUser.id,
        message: caption,
        message_type: "file",
        file_name: meta.file_name,
        file_path: meta.file_path,
        file_mime: meta.file_mime,
        file_size: meta.file_size,
      });

      await api.post("/typing.php", {
        receiver_id: selectedUser.id,
        is_typing: false,
      });
      setText("");
      fetchMessages();
      if (fileInputRef.current) {
        fileInputRef.current.value = "";
      }
    } catch (requestError) {
      setError(requestError?.response?.data?.message || "Failed to upload file");
    }
  };

  const renderMessageBody = (m) => {
    if (m.message_type === "file" && m.file_path) {
      const src = fileUrl(m.file_path);
      const isImage = (m.file_mime || "").startsWith("image/");
      return (
        <div>
          {isImage ? (
            <div className="file-preview">
              <a href={src} target="_blank" rel="noreferrer">
                <img src={src} alt={m.file_name || "file"} />
              </a>
            </div>
          ) : (
            <p>
              <a className="file-link" href={src} target="_blank" rel="noreferrer">
                {m.file_name || "Download file"}
              </a>
            </p>
          )}
          {m.message && m.message !== m.file_name && <p>{m.message}</p>}
        </div>
      );
    }
    return <p>{m.message}</p>;
  };

  const handleLogout = async () => {
    try {
      await api.post("/logout.php");
    } finally {
      onLogout();
    }
  };

  const messagesList = chatMode === "group" ? groupMessages : messages;
  const chatTargetReady = chatMode === "group" ? !!selectedGroup : !!selectedUser;
  const chatTitle =
    chatMode === "group"
      ? selectedGroup
        ? selectedGroup.name
        : "Select a group"
      : selectedUser
        ? `Chat with ${selectedUser.name}`
        : "Select a user";

  return (
    <div className="screen chat-screen">
      <aside className="users-panel">
        <div className="panel-header sidebar-header">
          <div className="sidebar-user">
            <div className="user-avatar user-avatar-me" aria-hidden title={user.name}>
              {initials(user.name)}
            </div>
            <div>
              <h3 className="sidebar-title">{chatMode === "direct" ? "Messages" : "Groups"}</h3>
              <p className="muted sidebar-greeting">{user.name}</p>
            </div>
          </div>
          <button type="button" className="ghost-btn logout-btn" onClick={handleLogout}>
            Log out
          </button>
        </div>

        <div className="mode-switch" role="tablist">
          <button
            type="button"
            role="tab"
            aria-selected={chatMode === "direct"}
            className={`mode-btn ${chatMode === "direct" ? "active" : ""}`}
            onClick={goDirect}
          >
            Direct
          </button>
          <button
            type="button"
            role="tab"
            aria-selected={chatMode === "group"}
            className={`mode-btn ${chatMode === "group" ? "active" : ""}`}
            onClick={goGroup}
          >
            Groups
          </button>
        </div>

        {chatMode === "direct" ? (
          <div className="users-list">
            {users.map((u) => (
              <button
                key={u.id}
                className={`user-item ${selectedUser?.id === u.id ? "active" : ""}`}
                onClick={() => {
                  setSelectedUser(u);
                  setMessages([]);
                  fetchMessages(u);
                }}
              >
                <div className="user-row">
                  <div className="user-avatar user-avatar-list" aria-hidden>
                    {initials(u.name)}
                  </div>
                  <span
                    className={`status-dot ${u.online ? "online" : ""}`}
                    title={u.online ? "Online" : "Offline"}
                  />
                  <div className="user-text">
                    <span className="user-name">{u.name}</span>
                  </div>
                </div>
              </button>
            ))}
          </div>
        ) : (
          <div className="group-sidebar">
            <div className="new-group-box">
              <label className="field-label" htmlFor="new-group-name-input">
                New group
              </label>
              <input
                id="new-group-name-input"
                className="text-input new-group-name"
                placeholder="Team name…"
                value={newGroupName}
                onChange={(e) => setNewGroupName(e.target.value)}
              />
              <p className="muted new-group-label">Members</p>
              <div className="member-picks">
                {users
                  .filter((u) => u.id !== user.id)
                  .map((u) => (
                    <label key={u.id} className="member-pick">
                      <input
                        type="checkbox"
                        checked={newGroupMemberIds.includes(u.id)}
                        onChange={() => toggleNewGroupMember(u.id)}
                      />
                      <span>{u.name}</span>
                    </label>
                  ))}
              </div>
              <button type="button" className="primary-btn small-btn new-group-submit" onClick={handleCreateGroup}>
                Create group
              </button>
            </div>
            <div className="users-list">
              {groups.map((g) => (
                <button
                  key={g.id}
                  className={`user-item group-row ${selectedGroup?.id === g.id ? "active" : ""}`}
                  onClick={() => {
                    setSelectedGroup(g);
                    setGroupMessages([]);
                    fetchGroupMessages(g);
                  }}
                >
                  <div className="user-row">
                    <div className="user-avatar user-avatar-group" aria-hidden>
                      {initials(g.name)}
                    </div>
                    <div className="user-text">
                      <span className="user-name">{g.name}</span>
                      <small className="muted group-meta">{g.member_ids.length} members</small>
                    </div>
                  </div>
                </button>
              ))}
            </div>
          </div>
        )}
      </aside>

      <section className="chat-panel">
        <header className="panel-header chat-topbar">
          <div className="chat-topbar-text">
            <h3 className="chat-title">{chatTitle}</h3>
            {chatMode === "direct" && selectedUser && (
              <p className="muted chat-subtitle">Private conversation</p>
            )}
            {chatMode === "group" && selectedGroup && (
              <p className="muted chat-subtitle">{selectedGroup.member_ids.length} people in this group</p>
            )}
          </div>
        </header>
        {chatMode === "direct" && (
          <div
            className={`typing-bar ${typers.length ? "typing-bar--active" : ""}`}
            aria-live="polite"
            aria-label={
              typers.length ? `${typers.map((t) => t.name).join(", ")} is typing` : undefined
            }
          >
            {typers.length ? (
              <>
                <span className="typing-dots" aria-hidden>
                  <span />
                  <span />
                  <span />
                </span>
                <span className="typing-text">
                  <strong>{typers.map((t) => t.name).join(", ")}</strong>
                  <span className="typing-suffix"> is typing</span>
                </span>
              </>
            ) : selectedUser ? (
              <span className="typing-placeholder" aria-hidden>
                {"\u00a0"}
              </span>
            ) : null}
          </div>
        )}

        <div className="messages-box">
          {chatMode === "direct" && !selectedUser && (
            <div className="empty-state">
              <div className="empty-icon" aria-hidden />
              <p className="empty-title">Choose someone</p>
              <p className="muted empty-desc">Select a person from the list to read and send messages.</p>
            </div>
          )}
          {chatMode === "group" && !selectedGroup && (
            <div className="empty-state">
              <div className="empty-icon empty-icon-group" aria-hidden />
              <p className="empty-title">Your groups</p>
              <p className="muted empty-desc">Create a new group or open one from the sidebar.</p>
            </div>
          )}
          {messagesList.map((m) => {
            const sentByMe = m.sender_id === user.id;
            return (
              <div
                key={m.id}
                className={`message-row ${sentByMe ? "sent" : "received"}`}
              >
                <div className="message-bubble">
                  {chatMode === "group" && !sentByMe && m.sender_name ? (
                    <div className="sender-name">{m.sender_name}</div>
                  ) : null}
                  {renderMessageBody(m)}
                  <small>{formatTime(m.created_at)}</small>
                </div>
              </div>
            );
          })}
        </div>

        <div className="composer">
          <div className="composer-inner">
          <input
            ref={fileInputRef}
            type="file"
            className="hidden-file"
            onChange={(e) => uploadAndSendFile(e.target.files?.[0])}
          />
          <button
            type="button"
            className="icon-btn file-btn"
            title="Attach file"
            onClick={() => fileInputRef.current?.click()}
            disabled={!chatTargetReady}
          >
            <span className="icon-btn-label" aria-hidden>
              +
            </span>
            <span className="sr-only">Attach file</span>
          </button>
          <input
            className="text-input composer-input"
            value={text}
            onChange={(e) => {
              const value = e.target.value;
              setText(value);
              if (chatMode !== "direct" || !selectedUser) return;

              if (value.trim() === "") {
                setTypingState(false);
                return;
              }

              setTypingState(true);
              if (typingTimeoutRef.current) {
                clearTimeout(typingTimeoutRef.current);
              }
              typingTimeoutRef.current = setTimeout(() => {
                setTypingState(false);
              }, 90000);
            }}
            placeholder={chatMode === "group" ? "Message the group…" : "Type a message…"}
            disabled={!chatTargetReady}
            onKeyDown={(e) => {
              if (e.key === "Enter") {
                if (chatMode === "group") {
                  sendGroupMessage();
                } else {
                  sendMessage();
                }
              }
            }}
          />
          <button
            type="button"
            className="primary-btn send-btn"
            onClick={() => (chatMode === "group" ? sendGroupMessage() : sendMessage())}
            disabled={!chatTargetReady}
          >
            Send
          </button>
          </div>
        </div>
        {error && (
          <div className="chat-toast error" role="alert">
            {error}
          </div>
        )}
      </section>
    </div>
  );
}

export default Chat;