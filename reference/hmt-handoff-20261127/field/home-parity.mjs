const same=(a,b)=>JSON.stringify(a)===JSON.stringify(b);

export function homeParityIssues(tr,en) {
  if (!tr || !en) return ['home-pair-incomplete'];
  const issues=new Set();
  for (const key of ['initial','rendered']) {
    const left=tr[key],right=en[key];
    if (!left.hero.image || left.hero.image!==right.hero.image) issues.add('home-pair-cover');
    if (left.homePhotos.length!==5 || !same(left.homePhotos,right.homePhotos)) issues.add('home-pair-profile-photos');
    if (left.homeQuestions.length!==4 || right.homeQuestions.length!==4 ||
        left.homeQuestions.some((q,i)=>!q.trim()||!right.homeQuestions[i].trim()||q===right.homeQuestions[i]))
      issues.add('home-pair-faq');
    const placement=['middle','bottom'];
    const cards=layer=>layer.banners.map(b=>b.businesses.map(({href,title})=>[href,title]));
    if (![left,right].every(layer=>same(layer.banners.map(b=>b.placement),placement) &&
          layer.banners.every(b=>b.businesses.length===3&&b.businesses.every(c=>c.href&&c.title))) ||
        !same(cards(left),cards(right))) issues.add('home-pair-business-order');
  }
  for (const home of [tr,en]) {
    if (home.initial.hero.image!==home.rendered.hero.image) issues.add('home-cover-changes-after-load');
  }
  return [...issues];
}
