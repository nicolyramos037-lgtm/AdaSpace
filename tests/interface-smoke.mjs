import vm from 'node:vm';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = dirname(dirname(fileURLToPath(import.meta.url)));
const php = process.env.ADASPACE_PHP_BIN || 'C:/xampp/php/php.exe';
const base = new URL(process.env.ADASPACE_BASE_URL || 'http://localhost/ProjetoConectaTI/ConectaTI/');
const slash = value => value.replaceAll('\\', '/');
const filesIn = dir => readdirSync(join(root, dir), { recursive: true, withFileTypes: true })
    .filter(entry => entry.isFile())
    .map(entry => slash(relative(root, join(entry.parentPath, entry.name))));
const src = file => readFileSync(join(root, file), 'utf8');
const checks = [];
let success = 0;
function check(name, task) { checks.push([name,task]); }
function run(binary, args, input) {
    const result = spawnSync(binary, args, { cwd: root, input, encoding: 'utf8', maxBuffer: 4 * 1024 * 1024 });
    assert.ifError(result.error);
    assert.equal(result.status, 0, (result.stdout || '') + (result.stderr || ''));
    return result.stdout;
}
const views = filesIn('views').filter(file => file.endsWith('.php'));
const phpFiles = ['index.php', 'logout.php', ...views,
    ...['config','controllers','dao','models'].flatMap(filesIn).filter(file=>file.endsWith('.php'))];
const publicViews = new Set(['views/login/login.php','views/cadastro/cadastro.php']);
const partials = new Set(['views/menu/menu.php','views/duvidas/_participante.php','views/perfil/_destaques.php','views/perfil/_conexao.php','views/perfil/_cabecalho.php','views/perfil/_informacoes.php','views/perfil/_editor.php','views/perfil/_interacoes.php','views/perfil/social.php']);
partials.add('views/duvidas/_card_duvida.php');
partials.add('views/duvidas/_card_publicacao.php');
partials.add('views/duvidas/_editor_postagem.php');
partials.add('views/notificacoes/_painel.php');
partials.add('views/acesso/componentes.php');
partials.add('views/acesso/cabecalho.php');
const logoEndpoint = 'views/empresa/logo.php';
const menuViews = views.filter(file => src(file).includes('/menu/menu.php'));
const localRoute = href => decodeURIComponent(new URL(href, base).pathname.slice(base.pathname.length));

for (const file of phpFiles) check('Sintaxe PHP: '+file, ()=>run(php,['-l',file]));
for (const file of [...filesIn('public/js'),...filesIn('public/landing')].filter(file=>file.endsWith('.js'))) {
    check('Sintaxe JavaScript: '+file, ()=>run(process.execPath,['--check',file]));
}
for (const file of phpFiles) {
    check('Referências locais: '+file, ()=>{
        for (const match of src(file).matchAll(/\/ProjetoConectaTI\/ConectaTI\/([\w/.-]+\.(?:php|css|js|svg|png|jpe?g|webp))(?=[?"'\s<#]|$)/gi)) {
            assert(existsSync(join(root, match[1])), 'Arquivo ausente: '+match[1]);
        }
    });
}
for (const file of filesIn('public/css').filter(file=>file.endsWith('.css'))) {
    check('Arquivos usados pelo CSS: '+file, ()=>{
        for (const match of src(file).matchAll(/url\(\s*["']?(\.\.?\/[^"'()]+)["']?\s*\)/g)) {
            assert(existsSync(join(root, dirname(file), match[1])), 'Recurso ausente: '+match[1]);
        }
    });
}

const roles = ['USUARIA','PROFISSIONAL','EMPRESA','ADMINISTRADORA'];
const mentorPath = 'views/profissionais/profissionais.php?secao=mentoras#mentoras-comunidade';
const exactRoutes = [
    ['views/cursos/detalhes.php','views/conteudos/conteudos.php'],
    ['views/oportunidades/cadastrar.php','views/oportunidades/cadastrar.php','EMPRESA'],
    ['views/empresa/perfil.php','views/empresa/perfil.php','EMPRESA'],
    ['views/empresa/editar.php','views/empresa/editar.php','EMPRESA'],
    [mentorPath,'views/profissionais/profissionais.php']
];
const routeCases = [...new Set([...menuViews,...exactRoutes.map(([route])=>route)])];
const payload = JSON.stringify({ roles, routes: routeCases });
const fixture = '<?php\n' + String.raw`$spec = json_decode($argv[1], true, 512, JSON_THROW_ON_ERROR);
$_SESSION = [];
session_start();
$result = [];
foreach ($spec['roles'] as $role) {
    $_SESSION['tipo'] = $role;
    foreach ($spec['routes'] as $route) {
        $_SERVER['SCRIPT_NAME'] = '/ProjetoConectaTI/ConectaTI/' . parse_url($route, PHP_URL_PATH);
        parse_str(parse_url($route, PHP_URL_QUERY) ?? '', $_GET);
        ob_start();
        include 'views/menu/menu.php';
        $result[$role][$route] = ob_get_clean();
    }
}
echo json_encode($result, JSON_THROW_ON_ERROR);
`;
const menu = JSON.parse(run(php,['--',payload],fixture));
const exclusive = {
    USUARIA: [],
    PROFISSIONAL: ['views/mentoria/solicitar.php','views/duvidas/recebidas.php'],
    EMPRESA: ['views/oportunidades/cadastrar.php','views/empresa/perfil.php','views/empresa/editar.php','views/duvidas/recebidas.php'],
    ADMINISTRADORA: ['views/admin/admin.php','views/admin/solicitacoes_mentoria.php']
};
const allExclusive = [...new Set(Object.values(exclusive).flat())];
for (const role of roles) for (const route of routeCases) {
    check('Menu '+role+': '+route, ()=>{
        const html = menu[role][route];
        assert.equal((html.match(/<header class="home-topbar">/g)||[]).length,1);
        const sidebar = html.match(/<aside class="home-community-sidebar">[\s\S]*?<\/aside>/)?.[0];
        assert(sidebar,'Menu lateral ausente');
        const header = html.match(/<header class="home-topbar">[\s\S]*?<\/header>/)?.[0];
        assert(header && header.includes('data-account-menu'),'Menu de conta ausente');
        assert.match(header, /data-topbar-open="connections"[\s\S]*data-topbar-panel="connections"[\s\S]*data-notifications-trigger/,
            'Painel de conexões ausente ao lado do sino');
        assert.equal([...sidebar.matchAll(/<a\b/g)].length,7,'A barra lateral deve ter sete atalhos');
        for (const destination of ['views/favoritos/favoritos.php','views/perfil/perfil.php','views/notificacoes/notificacoes.php','logout.php']) {
            assert(!sidebar.includes(destination),destination+' repetido na barra lateral');
            assert(header.includes(destination),destination+' ausente no topo');
        }
        if (route.startsWith('views/profissionais/profissionais.php')) {
            assert(!header.includes('diretorio-nav-global'), 'Profissionais deve usar a navegação compartilhada');
        }
        const shellHeader = header;
        const anchors = [...(sidebar+shellHeader.replace(/<a\s+class="home-brand"[\s\S]*?<\/a>/,'' )).matchAll(/<a\b[^>]*href="([^"]+)"[^>]*>/g)];
        const destinations = anchors.map(anchor=>localRoute(anchor[1]));
        assert.equal(new Set(anchors.map(anchor=>anchor[1])).size,anchors.length,'Atalho duplicado');
        for (const destination of destinations) assert(existsSync(join(root,destination)),destination);
        for (const restricted of allExclusive) {
            assert.equal(destinations.includes(restricted),exclusive[role].includes(restricted),restricted);
        }
        const current = anchors.filter(anchor=>anchor[0].includes('aria-current="page"'));
        assert(current.length <= 1,'Mais de uma aba ativa');
        const expected = exactRoutes.find(([candidate,,required])=>candidate===route&&(!required||required===role));
        if (expected) {
            const href = new URL(current[0]?.[1] || '',base);
            assert.equal(localRoute(href.href)+href.search+href.hash,expected[1]);
        }
    });
}
function request(file, options={}) {
    return fetch(new URL(file,base), { ...options, redirect:'manual', signal:AbortSignal.timeout(8000) });
}
for (const file of [...publicViews,'public/landing/','public/css/style.css','public/css/home-redesign.css','public/css/adaptacao.css','public/img/logo-aquarela.png']) {
    check('HTTP público: '+file, async ()=>{
        const response=await request(file);
        assert.equal(response.status,200);
        await response.arrayBuffer();
    });
}
for (const file of [...views.filter(file=>!publicViews.has(file)&&!partials.has(file)&&file!==logoEndpoint),'index.php','logout.php']) {
    check('HTTP sem sessão: '+file, async ()=>{
        const response=await request(file);
        assert([301,302,303,307,308].includes(response.status),'Status '+response.status);
        assert.equal(new URL(response.headers.get('location'),new URL(file,base)).href,
            new URL('views/login/login.php',base).href);
    });
}
check('Logotipo inexistente retorna 404',async ()=>{
    assert.equal((await request(logoEndpoint)).status,404);
});
check('Pré-preenchimento da apresentação',async ()=>{
    const response=await request('views/cadastro/cadastro.php',{
        method:'POST', body:new URLSearchParams({landing_prefill:'1',nome:'Ada Teste',email:'checagem@example.invalid'})
    });
    assert.equal(response.status,200);
    const html=await response.text();
    assert.match(html,/value="Ada Teste"/);
    assert.match(html,/value="checagem@example.invalid"/);
});
check('Cadastro rejeita token inválido',async ()=>{
    const response=await request('views/cadastro/cadastro.php',{
        method:'POST',body:new URLSearchParams({csrf_token:'invalido'})
    });
    assert.equal(response.status,200);
    assert.match(await response.text(),/A sessão do formulário expirou/);
});
check('Login informa credenciais inválidas',async ()=>{
    const response=await request('views/login/login.php',{
        method:'POST',body:new URLSearchParams({email:'checagem-interface@example.invalid',senha:'credencial-invalida'})
    });
    assert.equal(response.status,200);
    assert.match(await response.text(),/E-mail ou senha incorretos/);
});
check('Banco em modo somente leitura',()=>{
    const output=run(php,[],String.raw`<?php
require 'config/conexao.php';
echo $conexao->query('SELECT DATABASE()')->fetch_row()[0];
`);
    assert.equal(output.trim(),process.env.ADASPACE_DATABASE || 'ada space');
});
for (const kind of ['home','shell']) {
    check('Busca JavaScript: '+kind, ()=>{
        const shell = kind === 'shell';
        const key = shell ? 'data-shell-search-' : 'data-search-';
        const items = [{textContent:'Cursos'}, {textContent:'Eventos'}];
        const sections = items.map(item=>({querySelectorAll:()=>[item]}));
        const empty = {};
        let onInput;
        const input = {addEventListener:(type,fn)=>{ assert.equal(type,'input'); onInput=fn; }};
        const document = {
            addEventListener:(type,fn)=>{assert.equal(type,'DOMContentLoaded'); fn();},
            querySelector:selector=>({
                [shell ? '[data-shell-search]' : '[data-home-search]']:input,
                ['['+key+'empty]']:empty
            })[selector] || null,
            querySelectorAll:selector=>({
                ['['+key+'item]']:items,['['+key+'section]']:sections
            })[selector] || []
        };
        vm.runInNewContext(src('public/js/home.js'),{document});
        input.value='  CURSOS  '; onInput();
        assert.deepEqual(items.map(item=>item.hidden),[false,true]);
        assert.deepEqual(sections.map(section=>section.hidden),[false,true]);
        assert.equal(empty.hidden,true);
        input.value='nenhuma correspondência'; onInput();
        assert.equal(empty.hidden,false);
        input.value=''; onInput();
        assert(items.every(item=>!item.hidden));
    });
}

check('Carrossel respeita movimento reduzido',()=>{
    const calls = [];
    let click;
    const track = {clientWidth:500,scrollBy:options=>calls.push(options)};
    const button = {getAttribute:()=>'-1',addEventListener:(type,fn)=>{assert.equal(type,'click');click=fn;}};
    const document = {
        addEventListener:(_,fn)=>fn(),
        querySelector:selector=>selector==='[data-events-track]' ? track : null,
        querySelectorAll:selector=>selector==='[data-carousel-direction]' ? [button] : []
    };
    vm.runInNewContext(src('public/js/home.js'),{document,window:{matchMedia:()=>({matches:true})}});
    click();
    assert.equal(calls[0].left,-400);
    assert.equal(calls[0].behavior,'auto');
});

check('Menu de conta fecha com Escape e devolve o foco',()=>{
    let focus = false, keydown, outsideClick;
    const inside = {};
    const menu = {
        open:true,
        contains:target=>target === inside,
        querySelector:()=>({focus:()=>{focus=true;}}),
        addEventListener:(type,handler)=>{if(type==='keydown')keydown=handler;}
    };
    const document = {
        addEventListener:(type,handler)=>{
            if(type==='DOMContentLoaded')handler();
            if(type==='click')outsideClick=handler;
        },
        querySelector:selector=>selector==='[data-account-menu]' ? menu : null,
        querySelectorAll:()=>[]
    };
    vm.runInNewContext(src('public/js/home.js'),{document});
    outsideClick({target:inside});
    assert.equal(menu.open,true);
    keydown({key:'Escape'});
    assert.equal(menu.open,false);
    assert.equal(focus,true);
    menu.open = true;
    outsideClick({target:{}});
    assert.equal(menu.open,false);
});
check('Diretório mantém acesso à seção de mentoras',()=>{
    const directory = src('views/profissionais/profissionais.php');
    assert.match(directory, /"mentoras-comunidade"\s*=>\s*"Mentoras"/);
    assert.match(directory, /id="<\?= \$id \?>"\s+href="#<\?= \$id \?>"\s+data-directory-tab/);
});
for (const [name,task] of checks) {
    try { await task(); success++; }
    catch (error) { console.error('FALHA — '+name+' — '+error.message); }
}
console.log(`${success}/${checks.length} verificações passaram.`);
if(success!==checks.length) process.exitCode=1;
