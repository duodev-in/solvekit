/**
 * Ranking for the site search. Pure functions over the index served by /search-index.json:
 * { sections: [title], categories: [[title, section, basePath]], tools: [[title, description, slug, category]] }.
 * A tool's URL is its category's base path followed by its slug.
 */

const WORD_BREAK = /[^a-z0-9]+/;

// Typing "bmi" should find "BMI Calculator" before "BMI Calculator for Kids".
const GENERAL_SUFFIXES = ['calculator', 'converter', 'conversion', 'generator'];

export function normalise(text) {
    return String(text ?? '')
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9%]+/g, ' ')
        .trim();
}

/**
 * Prepares the index once: lower-cased text and title words for each tool.
 */
export function prepare(index) {
    return index.tools.map(([title, description, slug, categoryIndex], position) => {
        const [category = '', sectionIndex, basePath = ''] = index.categories[categoryIndex] ?? [];
        const section = index.sections[sectionIndex] ?? '';
        const titleText = normalise(title);
        // "BMI Calculator – Body Mass Index" and "BMR Calculator (Basal Metabolic Rate)" are the general
        // tools for "BMI Calculator" and "BMR Calculator": the name before the dash or bracket is what counts.
        const coreText = normalise(title.split(/\s[–—-]\s|\s?\(/)[0]) || titleText;

        return {
            title,
            description,
            path: `${basePath}/${slug}`,
            section,
            category,
            position,
            titleText,
            coreText,
            titleWords: titleText.split(WORD_BREAK).filter(Boolean),
            restText: normalise(`${description} ${category} ${section}`),
        };
    });
}

/**
 * Score of one query word against one tool, or 0 when it does not match at all.
 * A match in the title always outranks a match in the description, category or section.
 */
function scoreToken(tool, token) {
    if (tool.titleWords.includes(token)) {
        return 12;
    }

    if (tool.titleWords.some((word) => word.startsWith(token))) {
        return 8;
    }

    if (tool.titleText.includes(token)) {
        return 5;
    }

    if (tool.restText.includes(token)) {
        return 2;
    }

    return 0;
}

/**
 * The best matches for a query: every word typed must match somewhere, title matches rank first,
 * then the general tool before its variants (shorter names first), then catalogue order.
 */
export function rank(tools, query, limit = 8) {
    const queryText = normalise(query);
    const tokens = queryText.split(' ').filter(Boolean);

    if (tokens.length === 0) {
        return [];
    }

    const matches = [];

    for (const tool of tools) {
        let score = 0;
        let matched = true;

        for (const token of tokens) {
            const tokenScore = scoreToken(tool, token);

            if (tokenScore === 0) {
                matched = false;
                break;
            }

            score += tokenScore;
        }

        if (!matched) {
            continue;
        }

        if (tool.titleText === queryText || tool.coreText === queryText) {
            score += 40;
        } else if (GENERAL_SUFFIXES.some((suffix) => tool.coreText === `${queryText} ${suffix}`)) {
            score += 30;
        } else if (tool.titleText.startsWith(queryText)) {
            score += 20;
        } else if (tool.titleText.includes(queryText)) {
            score += 6;
        }

        matches.push({ tool, score });
    }

    matches.sort((a, b) => b.score - a.score || a.tool.coreText.length - b.tool.coreText.length || a.tool.titleText.length - b.tool.titleText.length || a.tool.position - b.tool.position);

    return matches.slice(0, limit).map((match) => match.tool);
}
