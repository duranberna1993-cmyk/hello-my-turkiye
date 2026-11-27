const equals = (actual,expected) => JSON.stringify(actual)===JSON.stringify(expected);
const name = /restaurants?|dining|places to eat/i;
const passes = (r, test) => Array.isArray(r) && r.length===1 && test(r[0]);

export function englishRestaurantIssues(evidence, reference, routes) {
  const issues=new Set();
  const add=(okay,reason)=>{if (!okay) issues.add(reason);};
  add(/\bTienne\b/i.test(evidence.font?.family??'') && [400,700].every(weight=>
    evidence.font.faces.some(face=>Number(face.weight)===weight && face.status==='loaded')),'restaurant-tienne');
  for (const layer of [evidence.initial,evidence.rendered]) {
    const r=layer.restaurant;
    if (!r) { issues.add('restaurant-directory'); continue; }
    add(equals(r.cardIds,reference.cardIds),'restaurant-tr-catalog-order');
    add(equals(r.filterKeys,reference.filterKeys),'restaurant-filter-parity');
    add(r.showcase===6,'restaurant-showcase-count');
    add(equals(r.cards.map(card=>[card.id,card.tier,card.grant]),reference.tiers),'restaurant-card-tier-parity');
    add(r.cards.every(card=>card.tier!=='basic'||(!card.detailLinks&&!card.websiteLinks&&!card.paidRibbon)),
      'restaurant-basic-card-policy');
    add(r.cards.every(card=>card.grant!=='publisher_funded_promotion'||!card.paidRibbon),
      'restaurant-publisher-grant-policy');
    add(equals(r.sections,reference.sections),'restaurant-layout-parity');
    add(layer.lang.toLowerCase().split('-')[0]==='en','restaurant-document-language');
    add(layer.canonical.length===1 && layer.canonical[0].url===routes['restaurants-en'],'restaurant-canonical');
    add(['tr','en'].every(lang=>passes(layer.hreflang.filter(x=>x.lang?.toLowerCase().split('-')[0]===lang),
      x=>x.url===routes['restaurants-'+lang])),'restaurant-hreflang');
    const robots=layer.robots.join(',').toLowerCase().split(/[,\s]+/);
    add(robots.includes('noindex')&&robots.includes('nofollow'),'restaurant-staging-robots');
    add(passes(r.titles,t=>name.test(t)),'restaurant-seo-title');
    add(passes(layer.social.description,d=>name.test(d)),'restaurant-seo-description');
    add(passes(layer.social['og:title'],t=>name.test(t)),'restaurant-og-title');
    add(passes(layer.social['og:image'],src=>Boolean(layer.hero.image)&&src===layer.hero.image),'restaurant-og-image');
    const pages=layer.schema.flatMap(s=>s.entities??[]).filter(n=>
      [n.type].flat().some(type=>['WebPage','CollectionPage'].includes(type)));
    add(!layer.schema.some(s=>s.invalid)&&pages.length===1&&pages[0].url===routes['restaurants-en'],'restaurant-schema-owner');
    add(passes(layer.H1,h=>name.test(h.text)&&(layer!==evidence.rendered||h.visible)),'restaurant-visible-topic-h1');
  }
  return [...issues];
}
