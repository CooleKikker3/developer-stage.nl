const relative = new Intl.RelativeTimeFormat('nl', { numeric: 'auto' });

// "vandaag", "gisteren", "3 dagen geleden", "2 maanden geleden"
export function timeAgo(date) {
  const days = Math.round((new Date(date) - new Date()) / 86_400_000);
  if (days > -30) return relative.format(days, 'day');
  if (days > -365) return relative.format(Math.round(days / 30), 'month');
  return relative.format(Math.round(days / 365), 'year');
}

// Sollicitatiedeadline (tot en met die dag): { text: "Nog 3 dagen", urgent: true } of null
export function deadlineText(date) {
  if (!date) return null;
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const days = Math.round((new Date(date + 'T00:00:00') - today) / 86_400_000);
  // In de 2 dagen marge na de deadline (daarna gaat hij van de kaart)
  if (days < 0) return { text: 'Deadline verlopen', urgent: true };
  if (days === 0) return { text: 'Laatste dag om te solliciteren', urgent: true };
  if (days <= 7) return { text: days === 1 ? 'Nog 1 dag' : `Nog ${days} dagen`, urgent: true };
  return { text: 'Tot ' + new Date(date + 'T00:00:00').toLocaleDateString('nl-NL', { day: 'numeric', month: 'short' }), urgent: false };
}

// "12 oktober 2026"
export function formatDate(date) {
  return new Date(date).toLocaleDateString('nl-NL', { day: 'numeric', month: 'long', year: 'numeric' });
}
