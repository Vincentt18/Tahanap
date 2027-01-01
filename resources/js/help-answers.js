const clean = (text) => text
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f'’‘-]/g, '')
    .replace(/[^a-z0-9]+/g, ' ')
    .trim();

const scoreFor = (text, words, keywords) => keywords.reduce((score, keyword) => {
    if (keyword.includes(' ')) {
        return score + (` ${text} `.includes(` ${keyword} `) ? 3 : 0);
    }

    return score + (words.some((word) => word === keyword || (keyword.length >= 4 && word.startsWith(keyword))) ? 1 : 0);
}, 0);

/**
 * The topics that fit a typed question best: none, one, or up to three that fit equally well.
 */
export const closestTopics = (typed, topics) => {
    const text = clean(typed);
    const words = text.split(' ');
    const scores = topics.map((topic) => scoreFor(text, words, topic.keywords));
    const best = Math.max(0, ...scores);

    return best === 0 ? [] : topics.filter((topic, index) => scores[index] === best).slice(0, 3);
};

/**
 * The one choice a typed answer points to, such as “ateneo”, “UP Diliman”, or “wifi”.
 */
export const matchingChoice = (typed, labels) => {
    const text = clean(typed);
    const exact = labels.findIndex((label) => clean(label) === text);
    if (exact !== -1) {
        return exact;
    }

    const scores = labels.map((label) => {
        const labelWords = clean(label).split(' ');
        const initials = labelWords.map((word) => word[0]).join('');
        const capitals = label.replace(/[^A-Z]/g, '').toLowerCase();
        const isInitials = (word) => word.length >= 2 && [initials, capitals].some((letters) => letters.length >= 3 && letters.startsWith(word));
        const words = text.split(' ').filter((word) => word.length >= 3 || isInitials(word));
        const found = words.filter((word) => isInitials(word) || labelWords.some((labelWord) => labelWord.length >= 4 && word.length >= 3 && labelWord.startsWith(word)));

        return found.length * 2 >= words.length ? found.length : 0;
    });
    const best = Math.max(0, ...scores);
    if (best > 0) {
        return scores.filter((score) => score === best).length === 1 ? scores.indexOf(best) : -1;
    }

    const joined = text.replaceAll(' ', '');
    const starting = labels.filter((label) => clean(label).replaceAll(' ', '').startsWith(joined));

    return joined.length >= 4 && starting.length === 1 ? labels.indexOf(starting[0]) : -1;
};

/**
 * Reads “3000”, “₱3,500”, or “3.5k” as an amount in pesos, or null when there is no number.
 */
export const typedAmount = (typed) => {
    const match = typed.match(/(\d[\d,]*(?:\.\d+)?)\s*(k\b)?/i);

    return match ? Math.round(Number(match[1].replaceAll(',', '')) * (match[2] ? 1000 : 1)) : null;
};
