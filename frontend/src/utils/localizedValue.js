/**
 * Resolve a Laravel translatable attribute to a renderable string.
 * Laravel returns translatable fields as objects keyed by locale (for example { ar, en }).
 */
export const getLocalizedValue = (value, locale = 'ar') => {
  if (typeof value === 'string') return value;
  if (typeof value === 'number') return String(value);
  if (!value || typeof value !== 'object' || Array.isArray(value)) return '';

  const requestedLocale = String(locale || 'ar')
    .trim()
    .toLowerCase()
    .split(/[-_]/)[0];
  const candidates = [...new Set([requestedLocale, 'ar', 'en'])];

  for (const candidate of candidates) {
    const localizedValue = value[candidate];
    if (typeof localizedValue === 'string' && localizedValue.trim() !== '') {
      return localizedValue;
    }
  }

  return Object.values(value).find(
    (entry) => typeof entry === 'string' && entry.trim() !== ''
  ) || '';
};
