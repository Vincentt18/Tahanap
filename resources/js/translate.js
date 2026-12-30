const translations = JSON.parse(document.getElementById('js-translations')?.textContent ?? '{}');

export const translate = (text) => translations[text] ?? text;
