// A single storage namespace per staging installation is required for atomic shared caps.
export async function reserveUsage(storage, input, entitlement, now = Date.now()) {
  const { visitor, operation, engine, units }=input;
  if (!/^[a-f0-9]{64}$/.test(visitor??'')||!['message','inference'].includes(operation))
    return {allowed:false,reason:'unverified_visitor'};
  if(operation==='inference' &&
      (!entitlement || entitlement.engine!==engine || entitlement.freePlanConfirmed!==true ||
       !Number.isSafeInteger(entitlement.expiresAt) || now>=entitlement.expiresAt ||
       !Number.isSafeInteger(entitlement.remaining) || !Number.isSafeInteger(units) || units<=0 ||
       units>entitlement.remaining || typeof entitlement.windowId!=='string' ||
       !/^[a-z0-9_-]{1,64}$/i.test(entitlement.windowId)))
    return {allowed:false,reason:'free_usage_unverified'};

  const minute=Math.floor(now/60000);
  const day=Math.floor(now/86400000);
  const checks=operation==='message'
    ? [['visitor:minute:'+minute+':'+visitor,1,5],['visitor:day:'+day+':'+visitor,1,50],['site:day:'+day,1,200]]
    : [['provider:'+engine+':'+entitlement.windowId,units,entitlement.remaining]];
  return storage.transaction(async txn=>{
    const counts=await Promise.all(checks.map(async ([key])=>(await txn.get(key))??0));
    if(checks.some(([,delta,max],i)=>!Number.isSafeInteger(counts[i])||counts[i]<0||counts[i]+delta>max))
      return {allowed:false,reason:'quota_exhausted'};
    await txn.put(Object.fromEntries(checks.map(([key,delta],i)=>[key,counts[i]+delta])));
    return {allowed:true};
  });
}
