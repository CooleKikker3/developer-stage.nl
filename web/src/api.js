// Kleine wrapper rond fetch voor de Laravel-API.
// In productie zet je VITE_API_URL in een .env-bestand, bijv. https://api.developer-stage.nl/api

const BASE_URL = import.meta.env.VITE_API_URL ?? '/api';
const TOKEN_KEY = 'developer-stage-token';

export class ApiError extends Error {
  constructor(status, data) {
    super(data?.message ?? `API-fout (${status})`);
    this.status = status;
    this.errors = data?.errors ?? {};
  }
}

export function getToken() {
  try {
    return localStorage.getItem(TOKEN_KEY);
  } catch {
    return null;
  }
}

export function setToken(token) {
  try {
    if (token) localStorage.setItem(TOKEN_KEY, token);
    else localStorage.removeItem(TOKEN_KEY);
  } catch {
    // localStorage geblokkeerd (bijv. privévenster): dan blijf je alleen deze sessie ingelogd
  }
}

// body mag een object zijn (wordt JSON) of FormData (voor het uploaden van bestanden)
export async function api(path, { method = 'GET', body } = {}) {
  const isForm = body instanceof FormData;
  const headers = { Accept: 'application/json' };
  // Bij FormData zet de browser zelf het juiste Content-Type (met boundary)
  if (body !== undefined && !isForm) headers['Content-Type'] = 'application/json';

  const token = getToken();
  if (token) headers.Authorization = `Bearer ${token}`;

  const response = await fetch(BASE_URL + path, {
    method,
    headers,
    body: body === undefined || isForm ? body : JSON.stringify(body),
  });

  if (response.status === 204) return null;

  const data = await response.json().catch(() => null);
  if (!response.ok) throw new ApiError(response.status, data);
  return data;
}
