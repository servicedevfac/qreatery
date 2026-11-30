/**
 * Visuel de repli pour un produit sans photo : pictogramme alimentaire et dégradé
 * choisis à partir du nom du produit et de sa catégorie.
 */
const VISUAL_RULES = [
    { pattern: /bissap|hibiscus/, emoji: '🍹', gradient: 'from-rose-500 to-fuchsia-700' },
    { pattern: /mojito|cocktail|passion|punch/, emoji: '🍹', gradient: 'from-lime-400 to-emerald-600' },
    { pattern: /jus|gingembre|nectar|smoothie|citronnade/, emoji: '🧃', gradient: 'from-amber-400 to-orange-600' },
    { pattern: /bi[eè]re|flag|castel|guinness/, emoji: '🍺', gradient: 'from-amber-400 to-yellow-600' },
    { pattern: /vin\b|champagne/, emoji: '🍷', gradient: 'from-rose-700 to-red-900' },
    { pattern: /caf[eé]|th[eé]\b|cappuccino|espresso/, emoji: '☕', gradient: 'from-amber-700 to-stone-800' },
    { pattern: /eau|soda|coca|fanta|sprite|boisson/, emoji: '🥤', gradient: 'from-sky-400 to-blue-600' },
    { pattern: /burger/, emoji: '🍔', gradient: 'from-amber-500 to-orange-700' },
    { pattern: /pizza/, emoji: '🍕', gradient: 'from-red-500 to-orange-600' },
    { pattern: /nem|rouleau|samoussa|beignet/, emoji: '🥟', gradient: 'from-yellow-500 to-amber-700' },
    { pattern: /crevette|gambas/, emoji: '🍤', gradient: 'from-orange-400 to-rose-600' },
    { pattern: /poisson|m[eé]rou|capitaine|thon|tilapia|garba/, emoji: '🐟', gradient: 'from-cyan-500 to-sky-700' },
    { pattern: /poulet|kedjenou|aile|chicken/, emoji: '🍗', gradient: 'from-amber-500 to-red-700' },
    { pattern: /b[oœ]euf|c[oô]te|steak|brochette|viande|agneau|mouton/, emoji: '🥩', gradient: 'from-red-600 to-rose-900' },
    { pattern: /salade|c[eé]sar|crudit/, emoji: '🥗', gradient: 'from-lime-500 to-green-700' },
    { pattern: /alloco|frite|banane|plantain/, emoji: '🍟', gradient: 'from-yellow-400 to-amber-600' },
    { pattern: /riz|atti[eé]k[eé]|foutou|placali|sauce|tchep/, emoji: '🍛', gradient: 'from-orange-500 to-amber-700' },
    { pattern: /fondant|chocolat|g[aâ]teau|tarte|dessert|cr[eè]me/, emoji: '🍰', gradient: 'from-pink-400 to-rose-600' },
    { pattern: /glace|sorbet/, emoji: '🍨', gradient: 'from-sky-300 to-indigo-500' },
    { pattern: /entr[eé]e|soupe|velout/, emoji: '🥣', gradient: 'from-orange-400 to-amber-600' },
];

const DEFAULT_VISUAL = { emoji: '🍽️', gradient: 'from-orange-400 to-brand-orange-dark' };

export function getProductVisual(productName, categoryName) {
    const haystack = `${productName || ''} ${categoryName || ''}`.toLowerCase();
    const match = VISUAL_RULES.find((rule) => rule.pattern.test(haystack));

    return match ? { emoji: match.emoji, gradient: match.gradient } : DEFAULT_VISUAL;
}

export function isDrinkCategory(categoryName) {
    return /boisson|cocktail|jus|drink|bar\b|rafra[iî]chissement/.test(String(categoryName || '').toLowerCase());
}

/**
 * HTML du visuel de repli, à placer dans un conteneur dimensionné (w-full h-full).
 */
export function productVisualHtml(productName, categoryName, sizeClass = 'text-4xl') {
    const visual = getProductVisual(productName, categoryName);

    return `<div class="w-full h-full bg-gradient-to-br ${visual.gradient} flex items-center justify-center ${sizeClass} select-none" role="img" aria-label="${String(productName || 'Produit').replace(/"/g, '&quot;')}"><span aria-hidden="true" class="drop-shadow">${visual.emoji}</span></div>`;
}
