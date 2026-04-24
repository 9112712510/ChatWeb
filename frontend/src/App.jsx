import { useEffect, useState } from "react";
import Login from "./Login";
import Chat from "./Chat";
import api from "./api";
import "./App.css";

function App() {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const loadSession = async () => {
      try {
        const res = await api.get("/me.php");
        setUser(res.data.data.user);
      } catch {
        setUser(null);
      } finally {
        setLoading(false);
      }
    };

    loadSession();
  }, []);

  if (loading) {
    return (
      <div className="screen center-screen boot-screen">
        <div className="boot-spinner" aria-hidden />
        <p className="boot-text">Loading…</p>
      </div>
    );
  }

  return user ? (
    <Chat user={user} onLogout={() => setUser(null)} />
  ) : (
    <Login setUser={setUser} />
  );
}

export default App;