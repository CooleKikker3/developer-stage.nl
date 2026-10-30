import { reactive } from 'vue';
import { api, getToken, setToken } from '@/api';
import { loadApplications, clearApplications } from '@/applications';

// Gedeelde inlogstatus: elk component dat dit importeert ziet dezelfde gegevens
export const auth = reactive({
  user: null,
});

export async function login(email, password) {
  const data = await api('/login', { method: 'POST', body: { email, password } });
  await startSession(data);
}

export async function register(name, email, password, passwordConfirmation) {
  const data = await api('/register', {
    method: 'POST',
    body: { name, email, password, password_confirmation: passwordConfirmation },
  });
  await startSession(data);
}

// Stuurt een herstellink per e-mail; geeft de melding van de API terug
export async function forgotPassword(email) {
  const { message } = await api('/forgot-password', { method: 'POST', body: { email } });
  return message;
}

// Nieuw wachtwoord met de code uit de e-mail. Daarna moet je opnieuw inloggen.
export async function resetPassword(token, email, password, passwordConfirmation) {
  const { message } = await api('/reset-password', {
    method: 'POST',
    body: { token, email, password, password_confirmation: passwordConfirmation },
  });
  return message;
}

export async function logout() {
  try {
    await api('/logout', { method: 'POST' });
  } finally {
    endSession();
  }
}

// Bij het opstarten: is er nog een token van de vorige keer?
export async function restoreSession() {
  if (!getToken()) return;
  try {
    auth.user = await api('/user');
    await loadApplications();
  } catch {
    endSession(); // token verlopen of ingetrokken
  }
}

async function startSession({ token, user }) {
  setToken(token);
  auth.user = user;
  await loadApplications();
}

function endSession() {
  setToken(null);
  auth.user = null;
  clearApplications();
}

// Bevestigingsmail opnieuw sturen; geeft de melding van de API terug
export async function resendVerification() {
  const { message } = await api('/email/resend', { method: 'POST' });
  return message;
}

// Account verwijderen (AVG): met wachtwoord ter bevestiging
export async function deleteAccount(password) {
  await api('/account', { method: 'DELETE', body: { password } });
  endSession();
}
