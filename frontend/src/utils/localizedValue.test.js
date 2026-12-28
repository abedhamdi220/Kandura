import { describe, expect, it } from 'vitest';
import { getLocalizedValue } from './localizedValue';

describe('localized API values', () => {
  it('selects the requested locale when Laravel returns a translation object', () => {
    expect(getLocalizedValue({ ar: 'كندورة بيضاء', en: 'White Kandura' }, 'en')).toBe('White Kandura');
  });

  it('normalizes locale tags and falls back to Arabic, then English', () => {
    expect(getLocalizedValue({ ar: 'كندورة', en: 'Kandura' }, 'en-GB')).toBe('Kandura');
    expect(getLocalizedValue({ ar: 'كندورة' }, 'en')).toBe('كندورة');
  });

  it('keeps string responses compatible with older or alternate API resources', () => {
    expect(getLocalizedValue('Classic Kandura', 'ar')).toBe('Classic Kandura');
  });

  it('returns an empty string rather than an object for missing or malformed values', () => {
    expect(getLocalizedValue(null, 'ar')).toBe('');
    expect(getLocalizedValue(undefined, 'en')).toBe('');
    expect(getLocalizedValue({ ar: '', en: null }, 'en')).toBe('');
    expect(getLocalizedValue(['ar', 'en'], 'ar')).toBe('');
  });
});
