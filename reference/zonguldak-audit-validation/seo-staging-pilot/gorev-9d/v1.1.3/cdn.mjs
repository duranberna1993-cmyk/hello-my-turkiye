import https from 'node:https';

const jakartaURL = 'https://fonts.googleapis.com/css?family=Plus+Jakarta+Sans:400%2C%2C600&display=swap&ver=4.14.1';
const css = new Map([
  [jakartaURL, ['Plus Jakarta Sans', [400,600]]],
  ['https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap&ver=7.1.5', ['Tienne', [400,700]]],
  ['https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap', ['Tienne', [400,700]]],
]);
const fontURL = /^https:\/\/fonts\.gstatic\.com\/s\/(?:tienne|plusjakartasans)\/v\d+\/[A-Za-z0-9_-]+\.woff2$/;

const jakartaKit = /^https:\/\/fonts\.gstatic\.com\/l\/font\?kit=[A-Za-z0-9_-]+&skey=ca4b9e62a7d41df5&v=v12$/;

function rejectedSrc(value) {
  const error = new Error('Unexpected font URL');
  error.rejectedSrc = (value ?? '').slice(0,2048);
  return error;
}

export function verifiedFonts(url, body, jakartaPins = new Set(), pinning = false) {
  const [family, weights] = css.get(url);
  const expected = family === 'Tienne' ? '/s/tienne/' : '/s/plusjakartasans/';
  const urls = new Set();
  const clean = body.replace(/\/\*[\s\S]*?\*\//g,'');
  const rest = clean.replace(/@font-face\s*\{([^{}]*)\}/g, (_, block) => {
    const fields = new Map();
    for (const declaration of block.split(';').map(s=>s.trim()).filter(Boolean)) {
      const match = /^([a-z-]+)\s*:\s*(.+)$/s.exec(declaration);
      if (!match || fields.has(match[1])) throw new Error('Invalid font CSS declaration');
      fields.set(match[1],match[2]);
    }
    const original = fields.get('font-family');
    if (![family, "'"+family+"'", '"'+family+'"'].includes(original) ||
        fields.get('font-style') !== 'normal' ||
        !weights.some(w=>String(w)===fields.get('font-weight'))) throw new Error('Unexpected font face');
    const src = /^url\((https:\/\/[^\s)]+)\)\s+format\(['"]woff2['"]\)$/.exec(fields.get('src')??'');
    const jakartaSrc = url === jakartaURL &&
      /^url\((['"]?)(https:\/\/[^\s)'"]+)\1\)\s+format\((['"])woff2\3\)$/.exec(fields.get('src')??'');
    const kit = jakartaSrc && jakartaKit.test(jakartaSrc[2]) &&
      (pinning || jakartaPins.has(jakartaSrc[2]));
    const regular = src && fontURL.test(src[1]) && new URL(src[1]).pathname.startsWith(expected);
    if (pinning ? !kit : !regular && !kit) throw rejectedSrc(fields.get('src'));
    for (const [key,value] of fields) {
      if (['font-family','font-style','font-weight','src'].includes(key)) continue;
      if (key==='font-display' && value==='swap') continue;
      if (key==='unicode-range' && /^U\+[0-9a-f?]+(?:-[0-9a-f]+)?(?:\s*,\s*U\+[0-9a-f?]+(?:-[0-9a-f]+)?)*$/i.test(value)) continue;
      throw new Error('Unexpected font CSS descriptor');
    }
    urls.add(kit ? jakartaSrc[2] : src[1]);
    return '';
  });
  if (rest.trim() || !urls.size) throw new Error('Unexpected CSS rules');
  return urls;
}

export function pinJakartaEvidence(body) {
  if (Buffer.byteLength(body) > 65536) throw new Error('Jakarta evidence exceeds size limit');
  const faces = [...body.replace(/\/\*[\s\S]*?\*\//g,'').matchAll(/@font-face\s*\{([^{}]*)\}/g)];
  const pins = verifiedFonts(jakartaURL,body,new Set(),true);
  const count = w => faces.filter(f=>/(?:^|;)\s*font-weight\s*:\s*(\d+)\s*(?:;|$)/.exec(f[1])?.[1]===String(w)).length;
  if (pins.size!==4 || faces.length!==8 || count(400)!==4 || count(600)!==4)
    throw new Error('Jakarta evidence must contain eight faces and four exact URLs');
  return pins;
}

const ua = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36';
function download(url, type) {
  return new Promise((resolve, reject) => {
    const limit = type==='stylesheet' ? 65536 : 524288;
    const req = https.get(url, {agent:false, rejectUnauthorized:true,
      headers:{'User-Agent':ua,Accept:type==='stylesheet'?'text/css':'font/woff2','Accept-Encoding':'identity'}}, res => {
      const response = {status:res.statusCode, contentType:String(res.headers['content-type']??''),body:Buffer.alloc(0)};
      if (response.status !== 200) {
        res.destroy();
        resolve(response);
        return;
      }
      const chunks=[];
      let size=0;
      res.on('data', chunk=>{
        size+=chunk.length;
        if(size>limit) req.destroy(new Error('CDN response exceeds size limit'));
        else chunks.push(chunk);
      });
      res.on('end',()=>resolve({...response,body:Buffer.concat(chunks)}));
      res.on('error',reject);
    });
    const deadline=setTimeout(()=>req.destroy(new Error('CDN timeout')),12000);
    req.on('close',()=>clearTimeout(deadline));
    req.on('error',reject);
  });
}

export function fontPolicy(transport=download, jakartaPins = new Set()) {
  const allowedFonts = new Set();
  return {
    permits(url,method,navigation,type) {
      return method==='GET' && !navigation &&
        ((type==='stylesheet' && css.has(url)) || (type==='font' && allowedFonts.has(url)));
    },
    async load(url,type,record) {
      if (!this.permits(url,'GET',false,type)) throw new Error('CDN URL outside font policy');
      const res=await transport(url,type);
      record.status=res.status;
      record.contentType=res.contentType;
      if (res.status!==200) throw new Error(res.status>=300&&res.status<400?'CDN redirect blocked':'CDN HTTP '+res.status);
      if(type==='stylesheet') {
        if(!/^text\/css(?:\s*;|$)/i.test(res.contentType)) throw new Error('Unexpected CDN CSS content type');
        try {
          for(const font of verifiedFonts(url,res.body.toString('utf8'),jakartaPins)) allowedFonts.add(font);
        } catch (error) {
          if (error.rejectedSrc !== undefined) record.rejectedSrc=error.rejectedSrc;
          throw error;
        }
      } else if(!/^(?:font\/woff2|application\/font-woff2|application\/octet-stream)(?:\s*;|$)/i.test(res.contentType) ||
          res.body.length<48 || res.body.subarray(0,4).toString()!=='wOF2' || res.body.readUInt32BE(8)!==res.body.length) {
        throw new Error('Invalid CDN WOFF2 response');
      }
      return {status:200,body:res.body,headers:{
        'content-type':type==='stylesheet'?'text/css; charset=utf-8':'font/woff2',
        ...(type==='font'?{'access-control-allow-origin':'https://hellomyturkiye.com'}:{}),
      }};
    },
  };
}
