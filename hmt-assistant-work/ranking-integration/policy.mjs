// These inputs are derived on the server from the central catalog and ad planner.
const priorities = new Map([['curated',0],['sponsor',1],['monthly',2]]);
const date = s => typeof s==='string' && /^\d{8}$/.test(s);

export function rankBusinesses(listings, campaigns, {city,topic,district,today}) {
  if (!date(today)) throw new TypeError('A WordPress-local date is required');
  const priority = new Map();
  for (const row of campaigns) {
    const rank = priorities.get(row.type);
    if (rank===undefined || row.verified!==true || row.city!==city || row.topic!==topic ||
        (district && row.district!==district) || !Number.isSafeInteger(row.id) || row.id<=0) continue;
    if(rank!==0 && (!date(row.start)||!date(row.end)||today<row.start||today>row.end)) continue;
    if(!priority.has(row.id)||rank<priority.get(row.id).rank) priority.set(row.id,{rank,type:row.type});
  }
  const eligible=new Map();
  for(const row of listings) {
    if(!Number.isSafeInteger(row.id)||row.id<=0||typeof row.name!=='string'||!row.name.trim()||row.name.length>400||
       row.city!==city||row.topic!==topic||(district&&row.district!==district)||eligible.has(row.id))continue;
    eligible.set(row.id,{id:row.id,name:row.name,placement:priority.get(row.id)?.type??'free'});
  }
  return [...eligible.values()].sort((a,b)=>(priority.get(a.id)?.rank??3)-(priority.get(b.id)?.rank??3)).slice(0,5);
}

export function affiliateLink(providers, {service,language,parameters={}}) {
  for(const provider of providers.filter(x=>x&&x.active===true&&x.verified===true&&x.service===service&&Array.isArray(x.languages)&&x.languages.includes(language)&&Number.isFinite(x.priority))
    .sort((a,b)=>a.priority-b.priority)){
    let url;
    try {url=new URL(provider.url);} catch {continue;}
    if(url.protocol!=='https:'||url.origin!==provider.verifiedOrigin||url.username||url.password||url.hash)continue;
    for(const [field,key] of Object.entries(provider.parameterMap??{})){
      const value=parameters[field];
      if(typeof value==='string'&&value.length<=120&&!url.searchParams.has(key))url.searchParams.set(key,value);
    }
    return {provider:provider.name,url:url.href,affiliate:true};
  }
  return null;
}

export async function authorizeModel(env, engine) {
  if(typeof env.HMT_FREE_USAGE_GUARD?.fetch!=='function')return false;
  try {
    const res=await env.HMT_FREE_USAGE_GUARD.fetch('https://usage-guard.internal/allow',{
      method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({engine}),
      signal:AbortSignal.timeout(3000),
    });
    if(!res.ok)return false;
    const grant=await res.json();
    return grant.engine===engine&&grant.freePlanConfirmed===true&&grant.budgetReserved===true;
  } catch {return false;}
}
