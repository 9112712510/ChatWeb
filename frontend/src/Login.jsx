import { useState } from "react";
import api from "./api";

function Login({ setUser }) {
  const [mode, setMode] = useState("login");
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState("");

  const submitAuth = async () => {
    setSubmitting(true);
    setError("");

    try {
      const endpoint = mode === "login" ? "/login.php" : "/register.php";
      const payload =
        mode === "login" ? { email, password } : { name, email, password };
      const res = await api.post(endpoint, payload);
      setUser(res.data.data.user);
    } catch (requestError) {
      setError(requestError?.response?.data?.message || "Request failed");
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="screen center-screen auth-screen">
      <div className="auth-backdrop" aria-hidden />
      <div className="auth-card">
        <div className="auth-brand">
          <span className="auth-logo" aria-hidden>
            ◇
          </span>
          <div>
            <h1 className="auth-title">Chat</h1>
            <p className="auth-tagline">Messages that stay in sync.</p>
          </div>
        </div>

        <div className="auth-tabs" role="tablist">
          <button
            type="button"
            role="tab"
            aria-selected={mode === "login"}
            className={`auth-tab ${mode === "login" ? "active" : ""}`}
            onClick={() => {
              setMode("login");
              setError("");
            }}
            disabled={submitting}
          >
            Sign in
          </button>
          <button
            type="button"
            role="tab"
            aria-selected={mode === "register"}
            className={`auth-tab ${mode === "register" ? "active" : ""}`}
            onClick={() => {
              setMode("register");
              setError("");
            }}
            disabled={submitting}
          >
            Register
          </button>
        </div>

        <p className="muted auth-lead">
          {mode === "login"
            ? "Welcome back — use your email or username."
            : "Create your account in a few seconds."}
        </p>

        <div className="auth-fields">
          {mode === "register" && (
            <input
              className="text-input"
              placeholder="Full name"
              value={name}
              onChange={(e) => setName(e.target.value)}
              autoComplete="name"
            />
          )}

          <input
            className="text-input"
            placeholder="Email or username"
            type="text"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            autoComplete="username"
          />
          <input
            className="text-input"
            placeholder="Password"
            type="password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            autoComplete={mode === "login" ? "current-password" : "new-password"}
          />
        </div>

        {error && <p className="error-text auth-error">{error}</p>}

        <button className="primary-btn auth-submit" onClick={submitAuth} disabled={submitting}>
          {submitting ? "Please wait…" : mode === "login" ? "Sign in" : "Create account"}
        </button>
      </div>
    </div>
  );
}

export default Login;