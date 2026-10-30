import { reactive } from 'vue';
import { api } from '@/api';

// "Mijn stages": per vacature-id de status en notities van de ingelogde student.
// Voorbeeld: { 3: { status: 'applied', notes: 'Mail gestuurd', vacancy: {...}, company: {...} } }
export const applications = reactive({});

export async function loadApplications() {
  const { data } = await api('/applications');
  clearApplications();
  for (const application of data) {
    applications[application.vacancy_id] = application;
  }
}

export function clearApplications() {
  for (const id of Object.keys(applications)) delete applications[id];
}

// Bewaren, of status/notities aanpassen. Zonder changes = alleen bewaren.
export async function saveApplication(vacancyId, changes = {}) {
  const { data } = await api(`/applications/${vacancyId}`, { method: 'PUT', body: changes });
  applications[vacancyId] = data;
}

export async function removeApplication(vacancyId) {
  await api(`/applications/${vacancyId}`, { method: 'DELETE' });
  delete applications[vacancyId];
}
