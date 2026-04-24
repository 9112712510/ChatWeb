import axios from "axios";

// Production: set VITE_API_BASE_URL in Netlify/Vercel env (full URL to the `backend` folder, no trailing slash).
const baseURL =
  import.meta.env.VITE_API_BASE_URL?.replace(/\/$/, "") ||
  "http://localhost:8080/chat-app/backend";

const api = axios.create({
  baseURL,
  withCredentials: true,
});

export default api;
