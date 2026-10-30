const relative = new Intl.RelativeTimeFormat('nl', { numeric: 'auto' });

// "vandaag", "gisteren", "3 dagen geleden", "2 maanden geleden"
export function timeAgo(date) {
  const days = Math.round((new Date(date) - new Date()) / 86_400_000);
  if (days > -30) return relative.format(days, 'day');
  if (days > -365) return relative.format(Math.round(days / 30), 'month');
  return relative.format(Math.round(days / 365), 'year');
}

// "12 oktober 2026"
export function formatDate(date) {
  return new Date(date).toLocaleDateString('nl-NL', { day: 'numeric', month: 'long', year: 'numeric' });
}
