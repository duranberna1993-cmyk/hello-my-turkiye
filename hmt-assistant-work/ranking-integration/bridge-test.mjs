import {readFile} from 'node:fs/promises';
import {createRequire} from 'node:module';
import {pathToFileURL} from 'node:url';
const req=createRequire(process.env.HMT_PHP_WASM_PROJECT||import.meta.url);
const {PHP}=await import(pathToFileURL(req.resolve('@php-wasm/universal')));
const {loadNodeRuntime}=await import(pathToFileURL(req.resolve('@php-wasm/node')));
const php=new PHP(await loadNodeRuntime('7.4',{emscriptenOptions:{processId:1}}));
php.mkdir('/fixture');
for(const name of ['ranking.php','affiliates.php','hmt-asistan-veri-koprusu.php','bridge-regression.php']){
 const source=name==='bridge-regression.php'?name:'wordpress/hmt-asistan-veri-koprusu/'+name;
 php.writeFile('/fixture/'+name,await readFile(new URL('./'+source,import.meta.url)));
}
const result=await php.run({scriptPath:'/fixture/bridge-regression.php'});
process.stdout.write(result.text);
if(result.errors)process.stderr.write(result.errors);
process.exit(result.exitCode);
