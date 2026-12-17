#!/usr/bin/env node
'use strict';

// Incumbent-preserving communications asset preparation. This intentionally
// follows the AST/binding and immutable-closure strategy of the proven
// applicant-scheduling prepare.cjs; it never activates or mutates manifests.
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const { createRequire } = require('node:module');
const req = createRequire(path.resolve('package.json'));
const acorn = req('acorn');
const eslintScope = req('eslint-scope');
const postcss = req('postcss');
const selectorParser = req('postcss-selector-parser');
const postcssTokenizer = req('postcss/lib/tokenize');
const svelteParse = req('svelte/compiler').parse;

function required(name) {
  const value = process.env[name]?.trim();
  if (!value) throw new Error(`${name} is required; no release defaults are permitted.`);
  return value;
}
function list(name) {
  const value = process.env[name];
  return value === undefined ? [] : [...new Set(value.split(',').map(item => item.trim()).filter(Boolean))];
}
const incumbent = path.resolve(required('RELEASE_BASE'));
const candidate = path.resolve(required('CANDIDATE_BUILD'));
const release = path.resolve(required('RELEASE_DIR'));
const suffix = required('RELEASE_SUFFIX');
const publicBuild = path.resolve(process.env.PUBLIC_BUILD ?? 'public/build');
const rootKey = 'resources/js/app.ts';
const targets = list('TARGET_KEYS');
const ownedNames = list('OWNED_COMPONENT_NAMES');
const newTargets = list('NEW_TARGET_KEYS');
const newComponentNames = list('NEW_COMPONENT_NAMES');
const routeOnlyTargets = list('ROUTE_ONLY_TARGET_KEYS');
const routeOnlyAllowed = new Set([
  'resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte',
  'resources/js/Pages/Setup/Programs/Hub.svelte',
  'resources/js/Pages/Staff/Home.svelte',
  'resources/js/Pages/ProgramHead/ProgramShow.svelte',
  'resources/js/Pages/Foundation/ResearchFacilitatorGuide.svelte',
]);
const routeOnlyMappings = [
  { from: '/communications/policies/create', to: '/communications/policies/public/create' },
  { from: '/staff/inquiries', to: '/communications/messages' },
  { from: '/communications/policies', to: '/communications/policies/public', exact: true },
  { from: '/knowledge', to: '/communications/faqs', exact: true },
];
const guideKeys = [
  'resources/js/Pages/Knowledge/Index.svelte',
  'resources/js/Pages/Knowledge/Create.svelte',
  'resources/js/Pages/Knowledge/Show.svelte',
  'resources/js/Pages/Communications/Policies/Index.svelte',
  'resources/js/Pages/Communications/Policies/Create.svelte',
  'resources/js/Pages/Communications/Policies/Edit.svelte',
  'resources/js/Pages/Admission/Inquiries/Index.svelte',
];
if (!targets.length) throw new Error('TARGET_KEYS must explicitly name the existing owned page entries.');
if (newComponentNames.includes('CommunicationsGuideTrigger')) {
  for (const key of [
    'resources/js/Pages/Knowledge/Index.svelte',
    'resources/js/Pages/Knowledge/Create.svelte',
    'resources/js/Pages/Knowledge/Show.svelte',
    'resources/js/Pages/Communications/Policies/Index.svelte',
  ]) {
    if (!targets.includes(key)) throw new Error(`CommunicationsGuideTrigger requires explicit TARGET_KEYS ownership for ${key}.`);
  }
  for (const name of ['PolicyForm', 'TourTriggerGlyph']) {
    if (!ownedNames.includes(name)) throw new Error(`CommunicationsGuideTrigger requires OWNED_COMPONENT_NAMES=${name} for its selected consumers.`);
  }
}
if (!/^[-A-Za-z0-9_.]+$/.test(suffix) || suffix === '.' || suffix === '..') throw new Error('RELEASE_SUFFIX must be a safe filename suffix.');
if (fs.existsSync(release)) throw new Error(`Release directory already exists; refusing overwrite: ${release}`);
if (!fs.statSync(incumbent).isDirectory() || !fs.statSync(candidate).isDirectory()) throw new Error('Release base and candidate build must be existing directories.');

const sha = value => crypto.createHash('sha256').update(value).digest('hex');
const mountedManifestBytes = fs.readFileSync(path.join(incumbent, 'manifest.json'));
const publicManifestBytes = fs.readFileSync(path.join(publicBuild, 'manifest.json'));
if (!mountedManifestBytes.equals(publicManifestBytes)) throw new Error('Mounted and public manifests are not byte-equal.');
const candidateManifestBytes = fs.readFileSync(path.join(candidate, 'manifest.json'));
const oldManifest = JSON.parse(mountedManifestBytes.toString('utf8'));
const nextManifest = JSON.parse(candidateManifestBytes.toString('utf8'));
const manifestSources = (manifest, key, description) => {
  const entry = manifest[key];
  if (!entry?.file || !entry.file.endsWith('.js')) throw new Error(`${description} JS manifest entry missing: ${key}`);
  return entry;
};
for (const key of [rootKey, ...targets]) manifestSources(oldManifest, key, 'Incumbent');
for (const key of [rootKey, ...targets, ...newTargets]) manifestSources(nextManifest, key, 'Candidate');
for (const key of targets) if (!oldManifest[key] || !nextManifest[key]) throw new Error(`TARGET_KEYS must exist in both manifests: ${key}`);
for (const key of routeOnlyTargets) {
  if (!routeOnlyAllowed.has(key)) throw new Error(`ROUTE_ONLY_TARGET_KEYS contains a page without approved route-only ownership: ${key}`);
  if (targets.includes(key) || newTargets.includes(key)) throw new Error(`Route-only target cannot also be adopted: ${key}`);
  manifestSources(oldManifest, key, 'Incumbent route-only');
  manifestSources(nextManifest, key, 'Candidate route-only');
  if (oldManifest[key].src !== nextManifest[key].src || nextManifest[key].src !== key) throw new Error(`Route-only manifest src identity changed: ${key}`);
}
for (const key of newTargets) if (oldManifest[key]) throw new Error(`NEW_TARGET_KEYS must be genuinely new entries: ${key}`);

const oldFileToKey = new Map();
const nextFileToKey = new Map();
for (const [key, entry] of Object.entries(oldManifest)) if (entry.file) oldFileToKey.set(entry.file, key);
for (const [key, entry] of Object.entries(nextManifest)) if (entry.file) nextFileToKey.set(entry.file, key);
const nameKeys = manifest => {
  const result = new Map();
  for (const [key, entry] of Object.entries(manifest)) if (entry.name && entry.file?.endsWith('.js')) {
    const keys = result.get(entry.name) ?? [];
    keys.push(key);
    result.set(entry.name, keys);
  }
  return result;
};
const oldByName = nameKeys(oldManifest);
function parse(text) { return acorn.parse(text, { ecmaVersion: 'latest', sourceType: 'module', ranges: true }); }
const modules = new Map();
function load(directory, manifest, key) {
  const entry = manifest[key];
  if (!entry?.file || !entry.file.endsWith('.js')) throw new Error(`Expected JS module ${key}`);
  const cacheKey = `${directory}:${entry.file}`;
  if (modules.has(cacheKey)) return modules.get(cacheKey);
  const text = fs.readFileSync(path.join(directory, entry.file), 'utf8');
  const ast = parse(text);
  const manager = eslintScope.analyze(ast, { ecmaVersion: 2022, sourceType: 'module', optimistic: true });
  const moduleScope = manager.scopes.find(scope => scope.type === 'module');
  if (!moduleScope) throw new Error(`No module scope in ${key}`);
  const bindingIds = new WeakMap();
  moduleScope.variables.forEach((variable, index) => {
    for (const identifier of [...variable.identifiers, ...variable.references.map(ref => ref.identifier)]) bindingIds.set(identifier, `M${index}`);
  });
  for (let statementIndex = 0; statementIndex < ast.body.length; statementIndex += 1) {
    const statement = ast.body[statementIndex];
    const locals = manager.scopes.filter(item => item.type !== 'module' && item.type !== 'global' && item.block.start >= statement.start && item.block.end <= statement.end);
    locals.forEach((localScope, scopeIndex) => localScope.variables.forEach((variable, variableIndex) => {
      for (const identifier of [...variable.identifiers, ...variable.references.map(ref => ref.identifier)]) bindingIds.set(identifier, `L${statementIndex}:${scopeIndex}:${variableIndex}`);
    }));
  }
  const imports = [];
  const exports = new Map();
  const exportVariables = new Map();
  for (const node of ast.body) {
    if (node.type === 'ImportDeclaration') imports.push({ node, source: node.source.value, specifiers: node.specifiers.map(spec => ({ node: spec, imported: spec.type === 'ImportNamespaceSpecifier' ? '*' : spec.type === 'ImportDefaultSpecifier' ? 'default' : spec.imported.name, local: spec.local.name, type: spec.type })) });
    if (node.type === 'ExportNamedDeclaration') {
      for (const spec of node.specifiers) {
        exports.set(spec.exported.name, bindingIds.get(spec.local) ?? `external:${spec.local.name}`);
        exportVariables.set(spec.exported.name, moduleScope.set.get(spec.local.name) ?? null);
      }
      if (node.declaration?.id) {
        exports.set(node.declaration.id.name, bindingIds.get(node.declaration.id) ?? `decl:${node.declaration.id.name}`);
        exportVariables.set(node.declaration.id.name, moduleScope.set.get(node.declaration.id.name) ?? null);
      }
      for (const declaration of node.declaration?.declarations ?? []) if (declaration.id.type === 'Identifier') {
        exports.set(declaration.id.name, bindingIds.get(declaration.id) ?? `decl:${declaration.id.name}`);
        exportVariables.set(declaration.id.name, moduleScope.set.get(declaration.id.name) ?? null);
      }
    }
    if (node.type === 'ExportDefaultDeclaration') {
      exports.set('default', node.declaration?.id ? bindingIds.get(node.declaration.id) ?? `decl:${node.declaration.id.name}` : 'default-expression');
      exportVariables.set('default', node.declaration?.id ? moduleScope.set.get(node.declaration.id.name) ?? null : null);
    }
  }
  const result = { key, entry, text, ast, manager, moduleScope, bindingIds, imports, exports, exportVariables };
  modules.set(cacheKey, result);
  return result;
}
function alphaBindingIds(module, manifest, importedNameOverrides = new Map(), ast = module.ast) {
  const variableByIdentifier = new WeakMap();
  for (const scope of module.manager.scopes) {
    if (scope.type === 'global') continue;
    for (const variable of scope.variables) for (const identifier of [...variable.identifiers, ...variable.references.map(ref => ref.identifier)]) variableByIdentifier.set(identifier, variable);
  }
  const idByVariable = new Map();
  const names = assetNames(manifest);
  for (const imp of module.imports) {
    const asset = imp.source.startsWith('./') ? `assets/${imp.source.slice(2)}` : null;
    const source = asset ? names.get(asset) ?? asset : imp.source;
    for (const spec of imp.specifiers) {
      const variable = module.moduleScope.set.get(spec.local);
      const imported = spec.type === 'ImportSpecifier' ? importedNameOverrides.get(spec.node.imported) ?? spec.imported : spec.imported;
      if (variable) idByVariable.set(variable, `IMPORT:${source}:${imported}`);
    }
  }
  let nextId = 0;
  walk(ast, node => {
    if (node.type !== 'Identifier') return;
    const variable = variableByIdentifier.get(node);
    if (variable && !idByVariable.has(variable)) idByVariable.set(variable, `B${nextId++}`);
  });
  return { variableByIdentifier, idByVariable };
}
function assetNames(manifest) {
  return new Map(Object.entries(manifest).filter(([, entry]) => entry.file).map(([key, entry]) => [entry.file, entry.src || entry.name || key.replace(/-[A-Za-z0-9_-]{8}(?=\.[^.]+$)/, '-HASH')]));
}
const oldAssetNames = assetNames(oldManifest);
const nextAssetNames = assetNames(nextManifest);
function privateClassNameMap(classNode) {
  const names = new Map();
  const visit = (node, root = false) => {
    if (!node || typeof node !== 'object') return;
    if (Array.isArray(node)) {
      for (const child of node) visit(child);
      return;
    }
    if (!root && ['ClassDeclaration', 'ClassExpression'].includes(node.type)) return;
    if (['MethodDefinition', 'PropertyDefinition'].includes(node.type) && node.key?.type === 'PrivateIdentifier' && !names.has(node.key.name)) {
      names.set(node.key.name, `PRIVATE:${names.size}`);
    }
    for (const [key, value] of Object.entries(node)) {
      if (!['start', 'end', 'range', 'loc', 'raw'].includes(key)) visit(value);
    }
  };
  visit(classNode, true);
  return names;
}
function normalizedPrivateName(node, scopes) {
  for (let index = scopes.length - 1; index >= 0; index -= 1) {
    const name = scopes[index].get(node.name);
    if (name) return { type: 'PrivateIdentifier', name };
  }
  return { type: 'PrivateIdentifier', name: node.name };
}
function normalizedShapes(module, manifest, importedNameOverrides = new Map(), body = module.ast.body) {
  const { variableByIdentifier, idByVariable } = alphaBindingIds(module, manifest, importedNameOverrides, { ...module.ast, body });
  const bindingId = identifier => idByVariable.get(variableByIdentifier.get(identifier)) ?? identifier.name;
  const names = manifest === oldManifest ? oldAssetNames : nextAssetNames;
  function normalize(node, parent = null, property = '', privateScopes = []) {
    if (typeof node === 'bigint') return { bigint: String(node) };
    if (node === null || typeof node !== 'object') return node;
    if (Array.isArray(node)) {
      const normalized = node.map(item => normalize(item, parent, property, privateScopes));
      if (
        ['ExportNamedDeclaration', 'ImportDeclaration'].includes(parent?.type) &&
        property === 'specifiers'
      ) {
        return normalized.sort((left, right) => {
          const leftText = JSON.stringify(left);
          const rightText = JSON.stringify(right);
          return leftText < rightText ? -1 : leftText > rightText ? 1 : 0;
        });
      }
      return normalized;
    }
    if (node.type === 'ClassDeclaration' || node.type === 'ClassExpression') privateScopes = [...privateScopes, privateClassNameMap(node)];
    if (node.type === 'PrivateIdentifier') return normalizedPrivateName(node, privateScopes);
    if (node.type === 'Identifier') {
      const semantic = parent && ((parent.type === 'MemberExpression' && property === 'property' && !parent.computed) || (['Property', 'MethodDefinition', 'PropertyDefinition'].includes(parent.type) && property === 'key' && !parent.computed));
      if (parent?.type === 'ExportSpecifier' && property === 'exported') return { type: 'Identifier', name: `EXPORT:${bindingId(parent.local)}` };
      if (parent?.type === 'ImportSpecifier' && property === 'imported') return { type: 'Identifier', name: importedNameOverrides.get(node) ?? node.name };
      return { type: 'Identifier', name: semantic ? node.name : bindingId(node) };
    }
    if (node.type === 'Literal' && typeof node.value === 'string') {
      const file = node.value.startsWith('./') ? `assets/${node.value.slice(2)}` : node.value;
      return { type: 'Literal', value: names.has(file) ? `ASSET:${names.get(file)}` : node.value };
    }
    const output = {};
    for (const [key, value] of Object.entries(node)) {
      if (['start', 'end', 'range', 'loc', 'raw'].includes(key)) continue;
      output[key] = normalize(value, node, key, privateScopes);
    }
    return output;
  }
  return body.map(statement => JSON.stringify(normalize(statement)));
}
function exportedBindingFingerprint(module, binding, manifest, alias = null, importedNameOverrides = new Map(), body = module.ast.body) {
  const variable = alias !== null ? module.exportVariables.get(alias) : /^M\d+$/.test(binding) ? module.moduleScope.variables[Number(binding.slice(1))] : null;
  const defaultExpression = alias === 'default' && !variable ? module.ast.body.find(node => node.type === 'ExportDefaultDeclaration')?.declaration : null;
  const definitions = variable?.defs?.map(definition => definition.node).filter(Boolean) ?? (defaultExpression ? [defaultExpression] : []);
  if (!definitions.length) return null;
  const { variableByIdentifier, idByVariable } = alphaBindingIds(module, manifest, importedNameOverrides, { ...module.ast, body });
  const names = manifest === oldManifest ? oldAssetNames : nextAssetNames;
  const normalize = (node, parent = null, property = '', privateScopes = []) => {
    if (typeof node === 'bigint') return { bigint: String(node) };
    if (node === null || typeof node !== 'object') return node;
    if (Array.isArray(node)) return node.map(value => normalize(value, parent, property, privateScopes));
    if (node.type === 'ClassDeclaration' || node.type === 'ClassExpression') privateScopes = [...privateScopes, privateClassNameMap(node)];
    if (node.type === 'PrivateIdentifier') return normalizedPrivateName(node, privateScopes);
    if (node.type === 'Identifier') {
      const semantic = parent && ((parent.type === 'MemberExpression' && property === 'property' && !parent.computed) || (['Property', 'MethodDefinition', 'PropertyDefinition'].includes(parent.type) && property === 'key' && !parent.computed));
      if (parent?.type === 'FunctionDeclaration' && property === 'id') return { type: 'Identifier', name: 'EXPORTED_FUNCTION' };
      if (parent?.type === 'ImportSpecifier' && property === 'imported') return { type: 'Identifier', name: importedNameOverrides.get(node) ?? node.name };
      const variableId = idByVariable.get(variableByIdentifier.get(node));
      return { type: 'Identifier', name: semantic ? node.name : variableId ?? node.name };
    }
    if (node.type === 'Literal' && typeof node.value === 'string') {
      const file = node.value.startsWith('./') ? `assets/${node.value.slice(2)}` : node.value;
      return { type: 'Literal', value: names.has(file) ? `ASSET:${names.get(file)}` : node.value };
    }
    const output = {};
    for (const [key, value] of Object.entries(node)) {
      if (['start', 'end', 'range', 'loc', 'raw'].includes(key)) continue;
      output[key] = normalize(value, node, key, privateScopes);
    }
    return output;
  };
  return JSON.stringify(definitions.map(node => normalize(node)));
}
function rootBindingFingerprint(module, manifest, alias) {
  const closure = consumedModuleClosure(module, [alias], false);
  const { variableByIdentifier, importLocalByVariable } = moduleVariableMap(module);
  const sourceIdentity = new Map();
  for (const imp of module.imports) {
    const asset = imp.source.startsWith('./') ? `assets/${imp.source.slice(2)}` : null;
    const dependency = asset ? (manifest === oldManifest ? oldFileToKey : nextFileToKey).get(asset) : null;
    if (!dependency) throw new Error(`Unmapped root import ${imp.source} while fingerprinting ${alias}.`);
    const entry = manifest[dependency];
    const identity = entry.src || entry.name || dependency;
    for (const spec of imp.specifiers) {
      const variable = module.moduleScope.set.get(spec.local);
      if (variable) sourceIdentity.set(variable, `IMPORT:${identity}:${spec.imported}`);
    }
  }
  const bindingIds = new Map();
  let nextBinding = 0;
  for (const variable of closure.variables) {
    const imported = sourceIdentity.get(variable);
    bindingIds.set(variable, imported ?? `MODULE:${nextBinding++}`);
  }
  function normalized(node, parent = null, property = '', localIds = new Map(), localCounter = { value: 0 }, privateScopes = []) {
    if (typeof node === 'bigint') return { bigint: String(node) };
    if (node === null || typeof node !== 'object') return node;
    if (Array.isArray(node)) return node.map(value => normalized(value, parent, property, localIds, localCounter, privateScopes));
    if (node.type === 'ClassDeclaration' || node.type === 'ClassExpression') privateScopes = [...privateScopes, privateClassNameMap(node)];
    if (node.type === 'PrivateIdentifier') return normalizedPrivateName(node, privateScopes);
    if (node.type === 'Identifier') {
      const semantic = parent && ((parent.type === 'MemberExpression' && property === 'property' && !parent.computed) || (['Property', 'MethodDefinition', 'PropertyDefinition'].includes(parent.type) && property === 'key' && !parent.computed));
      if (parent?.type === 'ImportSpecifier' && property === 'imported') return { type: 'Identifier', name: node.name };
      const variable = variableByIdentifier.get(node);
      const moduleId = bindingIds.get(variable);
      if (semantic) return { type: 'Identifier', name: node.name };
      if (moduleId) return { type: 'Identifier', name: moduleId };
      if (variable) {
        if (!localIds.has(variable)) localIds.set(variable, `LOCAL:${localCounter.value++}`);
        return { type: 'Identifier', name: localIds.get(variable) };
      }
      return { type: 'Identifier', name: node.name };
    }
    if (node.type === 'Literal' && typeof node.value === 'string') {
      const file = node.value.startsWith('./') ? `assets/${node.value.slice(2)}` : node.value;
      const names = manifest === oldManifest ? oldAssetNames : nextAssetNames;
      return { type: 'Literal', value: names.has(file) ? `ASSET:${names.get(file)}` : node.value };
    }
    const output = {};
    for (const [key, value] of Object.entries(node)) {
      if (['start', 'end', 'range', 'loc', 'raw'].includes(key)) continue;
      output[key] = normalized(value, node, key, localIds, localCounter, privateScopes);
    }
    return output;
  }
  const variable = module.exportVariables.get(alias);
  const seed = variable ? { binding: bindingIds.get(variable) ?? null } : {
    default: normalized(module.ast.body.find(node => node.type === 'ExportDefaultDeclaration')?.declaration ?? null),
  };
  const definitions = [];
  for (const consumed of closure.variables) {
    const localIds = new Map();
    const localCounter = { value: 0 };
    definitions.push({
      binding: bindingIds.get(consumed),
      definitions: consumed.defs.map(definition => definition.node).filter(Boolean).map(node => normalized(node, null, '', localIds, localCounter)),
    });
  }
  return JSON.stringify({ seed, definitions });
}
function directRootFunctionFingerprint(module, alias) {
  const variable = module.exportVariables.get(alias);
  const definitions = variable?.defs.map(definition => definition.node).filter(node => node?.type === 'FunctionDeclaration') ?? [];
  if (definitions.length !== 1) return null;
  const [implementation] = definitions;
  const { variableByIdentifier } = moduleVariableMap(module);
  const localIds = new Map();
  const captureNames = new Set();
  const normalize = (node, parent = null, property = '', privateScopes = []) => {
    if (typeof node === 'bigint') return { bigint: String(node) };
    if (node === null || typeof node !== 'object') return node;
    if (Array.isArray(node)) return node.map(value => normalize(value, parent, property, privateScopes));
    if (node.type === 'ClassDeclaration' || node.type === 'ClassExpression') privateScopes = [...privateScopes, privateClassNameMap(node)];
    if (node.type === 'PrivateIdentifier') return normalizedPrivateName(node, privateScopes);
    if (node.type === 'Identifier') {
      const semantic = parent && ((parent.type === 'MemberExpression' && property === 'property' && !parent.computed) || (['Property', 'MethodDefinition', 'PropertyDefinition'].includes(parent.type) && property === 'key' && !parent.computed));
      if (semantic) return { type: 'Identifier', name: node.name };
      if (node === implementation.id) return { type: 'Identifier', name: 'EXPORTED_FUNCTION' };
      const resolved = variableByIdentifier.get(node);
      if (resolved === variable) return { type: 'Identifier', name: 'EXPORTED_FUNCTION' };
      if (resolved?.scope?.type === 'module') {
        captureNames.add(resolved.name);
        return { type: 'Identifier', name: `CAPTURE:${resolved.name}` };
      }
      if (resolved) {
        if (!localIds.has(resolved)) localIds.set(resolved, `LOCAL:${localIds.size}`);
        return { type: 'Identifier', name: localIds.get(resolved) };
      }
      return { type: 'Identifier', name: node.name };
    }
    const output = {};
    for (const [key, value] of Object.entries(node)) {
      if (['start', 'end', 'range', 'loc', 'raw'].includes(key)) continue;
      output[key] = normalize(value, node, key, privateScopes);
    }
    return output;
  };
  return JSON.stringify({ captures: [...captureNames].sort(), implementation: normalize(implementation) });
}
const rootExportProofCache = new WeakMap();
function rootExportProofs(module, manifest, requestedAliases = null) {
  let cache = rootExportProofCache.get(module);
  if (!cache) {
    cache = { byAlias: new Map(), byFingerprint: new Map() };
    rootExportProofCache.set(module, cache);
  }
  const aliases = requestedAliases ?? [...module.exports.keys()];
  for (const alias of aliases) {
    if (cache.byAlias.has(alias)) continue;
    try {
      const fingerprint = sha(rootBindingFingerprint(module, manifest, alias));
      cache.byAlias.set(alias, fingerprint);
      const matches = cache.byFingerprint.get(fingerprint) ?? [];
      matches.push(alias);
      cache.byFingerprint.set(fingerprint, matches);
    } catch {
      cache.byAlias.set(alias, null);
    }
  }
  return cache;
}
const rootGuideAliasOverrides = new Map();
function semanticRootExports(next, old, requestedExports = null, consumerContext = null) {
  const aliases = new Map();
  const requested = requestedExports === null ? [...next.exports.keys()] : [...new Set(requestedExports)];
  let incumbentProofs = null;
  for (const alias of requested) {
    if (!next.exports.has(alias)) throw new Error(`Candidate root lacks consumed export ${alias}.`);
    if (alias === 'B' && old.exports.has('B')) {
      aliases.set('B', 'B');
      rootAliasEvidence.push({ candidateExport: 'B', incumbentExport: 'B', resolution: 'retained-button-contract' });
      continue;
    }
    const guideOverride = rootGuideAliasOverrides.get(alias);
    if (guideOverride) {
      if (guideOverride.incumbentAlias && !old.exports.has(guideOverride.incumbentAlias)) throw new Error(`Approved communications root alias ${alias} lost incumbent export ${guideOverride.incumbentAlias}.`);
      aliases.set(alias, guideOverride.releaseAlias);
      rootAliasEvidence.push({
        candidateExport: alias,
        incumbentExport: guideOverride.incumbentAlias ?? null,
        releaseExport: guideOverride.releaseAlias,
        candidateRootClosureSha256: guideOverride.candidateRootClosureSha256,
        incumbentRootClosureSha256: guideOverride.incumbentRootClosureSha256,
        resolution: guideOverride.resolution,
        consumerProof: guideOverride.consumerProof,
      });
      continue;
    }
    const candidateProofs = rootExportProofs(next, nextManifest, [alias]);
    const fingerprint = candidateProofs.byAlias.get(alias);
    if (!fingerprint) throw new Error(`Cannot fingerprint consumed root export ${alias}.`);
    incumbentProofs ??= rootExportProofs(old, oldManifest);
    const matches = incumbentProofs.byFingerprint.get(fingerprint) ?? [];
    const sameAliasMatches = matches.filter(candidate => candidate === alias);
    let selectedOldAlias = matches.length === 1 ? matches[0] : sameAliasMatches.length === 1 ? sameAliasMatches[0] : null;
    let resolution = matches.length === 1 ? 'unique-root-closure-fingerprint' : sameAliasMatches.length === 1 ? 'same-alias-with-root-closure-fingerprint' : null;
    let consumerProof = null;
    if (!selectedOldAlias && matches.length > 1) {
      const consumerMatches = consumerRootAliasMatches(alias, matches, consumerContext);
      if (consumerMatches.length === 1) {
        selectedOldAlias = consumerMatches[0].alias;
        resolution = 'unique-consumer-use-site-and-root-closure';
        consumerProof = consumerMatches[0];
      }
    }
    if (!selectedOldAlias && matches.length === 0) {
      const candidateImplementation = directRootFunctionFingerprint(next, alias);
      if (candidateImplementation) {
        const candidateImplementationSha256 = sha(candidateImplementation);
        const consumerMatches = consumerRootAliasMatches(alias, [...old.exports.keys()], consumerContext);
        const provenMatches = consumerMatches
          .map(match => ({ ...match, directFunctionFingerprint: directRootFunctionFingerprint(old, match.alias) }))
          .filter(match => match.directFunctionFingerprint === candidateImplementation);
        if (provenMatches.length === 1) {
          selectedOldAlias = provenMatches[0].alias;
          resolution = 'unique-consumer-use-site-and-direct-function-capture-abi';
          consumerProof = {
            ...provenMatches[0],
            candidateDirectFunctionSha256: candidateImplementationSha256,
            incumbentDirectFunctionSha256: sha(provenMatches[0].directFunctionFingerprint),
          };
          delete consumerProof.directFunctionFingerprint;
        }
      }
    }
    if (!selectedOldAlias) {
      const rootImport = consumerContext?.chain?.at(-1);
      const use = rootImport?.bindings.find(binding => binding.exportedName === alias) ?? null;
      const context = consumerContext ? {
        candidatePage: consumerContext.candidatePage,
        rootConsumerModule: rootImport?.module ?? null,
        rootImportSource: rootImport?.source ?? null,
        importedExport: alias,
        importLocalName: use?.localName ?? null,
        referenceSites: use?.referenceSites ?? [],
        transitiveImportChain: consumerContext.chain.map(step => ({ module: step.module, dependency: step.dependency, source: step.source, bindings: step.bindings.map(binding => ({ exportedName: binding.exportedName, localName: binding.localName })) })),
      } : null;
      throw new Error(`Consumed root export ${alias} has ambiguous semantic incumbent aliases: ${JSON.stringify({ aliases: matches.map(candidate => ({ alias: candidate, variable: old.exports.get(candidate) })), consumer: context })}`);
    }
    aliases.set(alias, selectedOldAlias);
    rootAliasEvidence.push({
      candidateExport: alias,
      incumbentExport: selectedOldAlias,
      candidateRootClosureSha256: fingerprint,
      incumbentRootClosureSha256: incumbentProofs?.byAlias.get(selectedOldAlias) ?? null,
      resolution,
      consumerProof,
    });
  }
  return aliases;
}
const exactKeyPeerCache = new Map();
function candidatePeerKeys(key) {
  const entry = nextManifest[key];
  const exactKeyPeer = oldManifest[key];
  if (entry?.file?.endsWith('.js') && exactKeyPeer?.file?.endsWith('.js')) {
    if (!exactKeyPeerCache.has(key)) {
      const candidateBytes = fs.readFileSync(path.join(candidate, entry.file));
      const incumbentBytes = fs.readFileSync(path.join(incumbent, exactKeyPeer.file));
      exactKeyPeerCache.set(key, candidateBytes.equals(incumbentBytes));
    }
    if (exactKeyPeerCache.get(key)) return [key];
  }
  const exact = Object.entries(oldManifest).filter(([, old]) => old.file?.endsWith('.js') && entry.src && old.src === entry.src).map(([oldKey]) => oldKey);
  if (exact.length) return exact;
  const byName = entry.name ? oldByName.get(entry.name) ?? [] : [];
  return byName;
}
const newComponentByName = new Map();
for (const name of newComponentNames) {
  const candidateEntries = Object.entries(nextManifest).filter(([, entry]) => entry.name === name && entry.file?.endsWith('.js'));
  const incumbentEntries = Object.entries(oldManifest).filter(([, entry]) => entry.name === name && entry.file?.endsWith('.js'));
  if (candidateEntries.length !== 1 || incumbentEntries.length !== 0) throw new Error(`NEW_COMPONENT_NAMES requires one new candidate and no incumbent manifest entry for ${name}; found ${candidateEntries.length}/${incumbentEntries.length}.`);
  const [key, entry] = candidateEntries[0];
  if (oldManifest[key]) throw new Error(`New component manifest key already exists in incumbent output: ${key}`);
  const sourcePath = entry.src ?? 'resources/js/Components/kit/Walkthrough/CommunicationsGuideTrigger.svelte';
  if (sourcePath !== 'resources/js/Components/kit/Walkthrough/CommunicationsGuideTrigger.svelte') throw new Error(`NEW_COMPONENT_NAMES candidate source changed unexpectedly: ${sourcePath}`);
  newComponentByName.set(name, { key, entry, sourcePath });
}
const newComponentKeys = [...newComponentByName.values()].map(component => component.key);
const newComponentByKey = new Map([...newComponentByName.values()].map(component => [component.key, component]));
const newSelectedKeys = [...newTargets, ...newComponentKeys];
const explicitlySelectedSource = key => targets.includes(key) || newSelectedKeys.includes(key) || ownedNames.includes(nextManifest[key]?.name);
const pairs = new Map();
const moduleVariableMapCache = new WeakMap();
function moduleVariableMap(module) {
  const cached = moduleVariableMapCache.get(module);
  if (cached) return cached;
  const variableByIdentifier = new WeakMap();
  const moduleVariables = new Set(module.moduleScope.variables);
  const importLocalByVariable = new Map();
  for (const scope of module.manager.scopes) {
    if (scope.type === 'global') continue;
    for (const variable of scope.variables) for (const identifier of [...variable.identifiers, ...variable.references.map(ref => ref.identifier)]) variableByIdentifier.set(identifier, variable);
  }
  for (const imp of module.imports) for (const spec of imp.specifiers) {
    const variable = module.moduleScope.set.get(spec.local);
    if (variable) importLocalByVariable.set(variable, spec.local);
  }
  const result = { variableByIdentifier, moduleVariables, importLocalByVariable };
  moduleVariableMapCache.set(module, result);
  return result;
}
function pureExpression(node) {
  if (!node) return true;
  if (['Literal', 'ThisExpression', 'Super', 'FunctionExpression', 'ArrowFunctionExpression'].includes(node.type)) return true;
  if (node.type === 'ArrayExpression') return node.elements.every(item => !item || pureExpression(item.type === 'SpreadElement' ? item.argument : item));
  if (node.type === 'ObjectExpression') return node.properties.every(property => property.type === 'Property' && (!property.computed || pureExpression(property.key)) && pureExpression(property.value));
  if (node.type === 'UnaryExpression') return pureExpression(node.argument);
  if (['BinaryExpression', 'LogicalExpression'].includes(node.type)) return pureExpression(node.left) && pureExpression(node.right);
  if (node.type === 'ConditionalExpression') return pureExpression(node.test) && pureExpression(node.consequent) && pureExpression(node.alternate);
  if (node.type === 'TemplateLiteral') return node.expressions.every(pureExpression);
  if (node.type === 'SequenceExpression') return node.expressions.every(pureExpression);
  if (node.type === 'ClassExpression') return pureClass(node);
  return false;
}
function pureClass(node) {
  return (!node.superClass || pureExpression(node.superClass)) && node.body.body.every(item => {
    if (item.type === 'MethodDefinition') return !item.computed || pureExpression(item.key);
    if (item.type === 'PropertyDefinition') return (!item.computed || pureExpression(item.key)) && pureExpression(item.value);
    if (item.type === 'StaticBlock') return item.body.every(pureStatement);
    return false;
  });
}
function pureStatement(node) {
  if (node.type === 'EmptyStatement' || node.type === 'FunctionDeclaration') return true;
  if (node.type === 'ExpressionStatement') return pureExpression(node.expression);
  if (node.type === 'VariableDeclaration') return node.declarations.every(declaration => pureExpression(declaration.init));
  if (node.type === 'ClassDeclaration') return pureClass(node);
  if (node.type === 'BlockStatement') return node.body.every(pureStatement);
  return false;
}
const consumedClosureCache = new WeakMap();
function consumedModuleClosure(module, requiredExports, includeSideEffects = true) {
  const cacheKey = `${includeSideEffects ? 'effects' : 'pure'}:${requiredExports === null ? '*' : [...new Set(requiredExports)].sort().join('\0')}`;
  let cache = consumedClosureCache.get(module);
  if (cache?.has(cacheKey)) return cache.get(cacheKey);
  const result = computeConsumedModuleClosure(module, requiredExports, includeSideEffects);
  if (!cache) {
    cache = new Map();
    consumedClosureCache.set(module, cache);
  }
  cache.set(cacheKey, result);
  return result;
}
function computeConsumedModuleClosure(module, requiredExports, includeSideEffects) {
  const { variableByIdentifier, moduleVariables, importLocalByVariable } = moduleVariableMap(module);
  const variables = new Set();
  const queue = [];
  const enqueue = variable => {
    if (variable && moduleVariables.has(variable) && !variables.has(variable)) {
      variables.add(variable);
      queue.push(variable);
    }
  };
  const selectedExports = requiredExports === null ? new Set(module.exports.keys()) : new Set(requiredExports);
  for (const alias of selectedExports) {
    const variable = module.exportVariables.get(alias);
    if (variable) enqueue(variable);
    else if (alias === 'default') {
      const defaultNode = module.ast.body.find(node => node.type === 'ExportDefaultDeclaration')?.declaration;
      if (defaultNode) walk(defaultNode, node => {
        if (node.type === 'Identifier') enqueue(variableByIdentifier.get(node));
      });
    } else {
      const reExport = module.ast.body.find(node => node.type === 'ExportNamedDeclaration' && node.source && node.specifiers.some(spec => spec.exported.name === alias));
      if (reExport) throw new Error(`Consumed re-export ${alias} is not statically attributable in ${module.key}.`);
    }
  }
  const scan = node => walk(node, current => {
    if (current.type === 'Identifier') enqueue(variableByIdentifier.get(current));
  });
  let processed = 0;
  const processQueue = () => {
    for (; processed < queue.length; processed += 1) {
      const variable = queue[processed];
      if (importLocalByVariable.has(variable)) continue;
      for (const definition of variable.defs) if (definition.node) scan(definition.node);
    }
  };
  processQueue();
  if (includeSideEffects) {
  // Retain dependencies of top-level side effects and impure, unconsumed
  // initializers even when they are not reachable through an exported API.
  for (const statement of module.ast.body) {
    if (statement.type === 'ImportDeclaration') continue;
    if (statement.type === 'ExportNamedDeclaration') {
      if (statement.source) throw new Error(`Re-export side-effect closure is unsupported in ${module.key}.`);
      if (!statement.declaration) continue;
      const declarations = statement.declaration.type === 'VariableDeclaration'
        ? statement.declaration.declarations
        : [statement.declaration];
      for (const declaration of declarations) {
        const name = declaration.id?.name;
        const variable = name ? module.moduleScope.set.get(name) : null;
        if (!variables.has(variable) && !pureStatement(statement.declaration.type === 'VariableDeclaration' ? { type: 'VariableDeclaration', declarations: [declaration] } : declaration)) scan(declaration);
      }
      continue;
    }
    if (statement.type === 'ExportDefaultDeclaration') {
      if (selectedExports.has('default') || pureExpression(statement.declaration)) continue;
      scan(statement.declaration);
      continue;
    }
    if (statement.type === 'FunctionDeclaration') {
      if (!variables.has(module.moduleScope.set.get(statement.id?.name))) continue;
      scan(statement);
      continue;
    }
    if (statement.type === 'VariableDeclaration') {
      for (const declaration of statement.declarations) {
        const variable = declaration.id?.name ? module.moduleScope.set.get(declaration.id.name) : null;
        if (!variables.has(variable) && !pureExpression(declaration.init)) scan(declaration);
      }
      continue;
    }
    if (statement.type === 'ClassDeclaration') {
      if (!variables.has(module.moduleScope.set.get(statement.id?.name)) && pureClass(statement)) continue;
      scan(statement);
      continue;
    }
    if (!pureStatement(statement)) scan(statement);
  }
  }
  processQueue();
  const imports = new Set([...variables].map(variable => importLocalByVariable.get(variable)).filter(Boolean));
  return { variables, imports, selectedExports };
}
const projectedModuleBodyCache = new WeakMap();
function projectModuleBody(module, closure, includeSideEffects = true) {
  let cache = projectedModuleBodyCache.get(closure);
  const cacheKey = includeSideEffects ? 'effects' : 'pure';
  if (cache?.has(cacheKey)) return cache.get(cacheKey);
  const result = computeProjectedModuleBody(module, closure, includeSideEffects);
  if (!cache) {
    cache = new Map();
    projectedModuleBodyCache.set(closure, cache);
  }
  cache.set(cacheKey, result);
  return result;
}
function computeProjectedModuleBody(module, closure, includeSideEffects) {
  const selected = closure.selectedExports;
  const keepDeclaration = declaration => {
    const name = declaration.id?.name;
    const variable = name ? module.moduleScope.set.get(name) : null;
    return closure.variables.has(variable) || (includeSideEffects && !pureStatement(declaration.type === 'VariableDeclarator' ? { type: 'VariableDeclaration', declarations: [declaration] } : declaration));
  };
  const result = [];
  for (const statement of module.ast.body) {
    if (statement.type === 'ImportDeclaration') {
      const specifiers = statement.specifiers.filter(spec => closure.imports.has(spec.local.name));
      if (specifiers.length || (includeSideEffects && statement.specifiers.length === 0)) result.push({ ...statement, specifiers });
      continue;
    }
    if (statement.type === 'ExportNamedDeclaration') {
      if (statement.source) {
        const specifiers = statement.specifiers.filter(spec => selected.has(spec.exported.name));
        if (specifiers.length) result.push({ ...statement, specifiers });
        continue;
      }
      if (statement.declaration?.type === 'VariableDeclaration') {
        const declarations = statement.declaration.declarations.filter(keepDeclaration);
        if (declarations.length) result.push({ ...statement, declaration: { ...statement.declaration, declarations } });
        continue;
      }
      if (statement.declaration) {
        const variable = statement.declaration.id?.name ? module.moduleScope.set.get(statement.declaration.id.name) : null;
        if (closure.variables.has(variable) || (includeSideEffects && !pureStatement(statement.declaration))) result.push(statement);
        continue;
      }
      const specifiers = statement.specifiers.filter(spec => selected.has(spec.exported.name));
      if (specifiers.length) result.push({ ...statement, specifiers });
      continue;
    }
    if (statement.type === 'ExportDefaultDeclaration') {
      if (selected.has('default') || (includeSideEffects && !pureExpression(statement.declaration))) result.push(statement);
      continue;
    }
    if (statement.type === 'FunctionDeclaration') {
      if (closure.variables.has(module.moduleScope.set.get(statement.id?.name))) result.push(statement);
      continue;
    }
    if (statement.type === 'VariableDeclaration') {
      const declarations = statement.declarations.filter(keepDeclaration);
      if (declarations.length) result.push({ ...statement, declarations });
      continue;
    }
    if (statement.type === 'ClassDeclaration') {
      if (closure.variables.has(module.moduleScope.set.get(statement.id?.name)) || (includeSideEffects && !pureClass(statement))) result.push(statement);
      continue;
    }
    if (includeSideEffects && !pureStatement(statement)) result.push(statement);
  }
  return result;
}
function moduleImportIdentities(module, manifest, fileToKey) {
  return module.imports.map(imp => {
    const asset = imp.source.startsWith('./') ? `assets/${imp.source.slice(2)}` : null;
    const key = asset ? fileToKey.get(asset) : null;
    if (!key) throw new Error(`Unmapped static import ${imp.source} in ${module.key}`);
    const entry = manifest[key];
    return entry.src || entry.name || key;
  });
}
const rootAliasEvidence = [];
function consumerUseFingerprint(module, localName) {
  const variable = module.moduleScope.set.get(localName);
  if (!variable) throw new Error(`No module import binding ${localName} in ${module.key}`);
  const normalizedUses = variable.references.map(reference => {
    const target = reference.identifier;
    const statement = module.ast.body.find(node => node.start <= target.start && node.end >= target.end);
    if (!statement) throw new Error(`Import binding ${localName} has a reference outside module statements in ${module.key}`);
    const normalizeNode = (node, parent = null, property = '') => {
      if (typeof node === 'bigint') return { bigint: String(node) };
      if (node === null || typeof node !== 'object') return node;
      if (Array.isArray(node)) return node.map(value => normalizeNode(value, parent, property));
      if (node.type === 'Identifier') {
        if (node === target) return { type: 'Identifier', name: parent?.type === 'Property' && property === 'key' && !parent.computed ? `TARGET_PROPERTY:${node.name}` : 'TARGET_BINDING' };
        const semantic = parent && ((parent.type === 'MemberExpression' && property === 'property' && !parent.computed) || (['Property', 'MethodDefinition', 'PropertyDefinition'].includes(parent.type) && property === 'key' && !parent.computed));
        return { type: 'Identifier', name: semantic ? node.name : 'BOUND_IDENTIFIER' };
      }
      const output = {};
      for (const [key, value] of Object.entries(node)) {
        if (['start', 'end', 'range', 'loc', 'raw'].includes(key)) continue;
        output[key] = normalizeNode(value, node, key);
      }
      return output;
    };
    return JSON.stringify({ read: reference.isRead(), write: reference.isWrite(), syntax: normalizeNode(statement) });
  });
  return sha(JSON.stringify(normalizedUses.sort()));
}
function consumerRootAliasMatches(candidateAlias, incumbentAliases, consumerContext) {
  const edge = consumerContext?.chain?.at(-1);
  if (!edge) return [];
  const bindingEvidence = edge.bindings.find(binding => binding.exportedName === candidateAlias);
  if (!bindingEvidence) return [];
  const candidateModule = load(candidate, nextManifest, edge.module);
  const oldKeys = candidatePeerKeys(edge.module);
  if (oldKeys.length !== 1) throw new Error(`Root alias consumer ${edge.module} has ${oldKeys.length} incumbent module peers.`);
  const incumbentModule = load(incumbent, oldManifest, oldKeys[0]);
  const candidateImport = candidateModule.imports.flatMap(imp => {
    const sourceAsset = imp.source.startsWith('./') ? `assets/${imp.source.slice(2)}` : null;
    return sourceAsset && nextFileToKey.get(sourceAsset) === rootKey
      ? imp.specifiers.filter(spec => spec.imported === candidateAlias && spec.local === bindingEvidence.localName)
      : [];
  })[0];
  if (!candidateImport) return [];
  const candidateFingerprint = consumerUseFingerprint(candidateModule, candidateImport.local);
  const incumbentImports = incumbentModule.imports.flatMap(imp => {
    const sourceAsset = imp.source.startsWith('./') ? `assets/${imp.source.slice(2)}` : null;
    return sourceAsset && oldFileToKey.get(sourceAsset) === rootKey
      ? imp.specifiers.filter(spec => incumbentAliases.includes(spec.imported)).map(spec => ({ alias: spec.imported, local: spec.local }))
      : [];
  });
  return incumbentImports
    .filter(binding => consumerUseFingerprint(incumbentModule, binding.local) === candidateFingerprint)
    .map(binding => ({ alias: binding.alias, local: binding.local, fingerprint: candidateFingerprint }));
}
function importUsageEvidence(module, spec) {
  const variable = module.moduleScope.set.get(spec.local);
  const references = variable?.references ?? [];
  return {
    exportedName: spec.imported,
    localName: spec.local,
    specifierRange: [spec.node.start, spec.node.end],
    referenceSites: references.slice(0, 8).map(reference => ({
      range: [reference.identifier.start, reference.identifier.end],
      excerpt: module.text.slice(Math.max(0, reference.identifier.start - 48), Math.min(module.text.length, reference.identifier.end + 48)),
    })),
    totalReferences: references.length,
  };
}
function rootCallImportsForProperties(module, expectedProperties, fileToKey = nextFileToKey) {
  const { variableByIdentifier } = moduleVariableMap(module);
  const matches = [];
  for (const imp of module.imports) {
    const asset = imp.source.startsWith('./') ? `assets/${imp.source.slice(2)}` : null;
    if (!asset || fileToKey.get(asset) !== rootKey) continue;
    for (const spec of imp.specifiers) {
      if (spec.type !== 'ImportSpecifier') continue;
      const variable = module.moduleScope.set.get(spec.local);
      const calls = [];
      walk(module.ast, node => {
        if (node.type !== 'CallExpression' || node.callee.type !== 'Identifier' || variableByIdentifier.get(node.callee) !== variable || node.arguments.length !== expectedProperties.length) return;
        const objects = node.arguments.map((argument, index) =>
          argument.type === 'MemberExpression' && !argument.computed && argument.property.name === expectedProperties[index]
            ? argument.object
            : null,
        );
        if (objects.some(object => !object)) return;
        const objectVariables = objects.map(object => object.type === 'Identifier' ? variableByIdentifier.get(object) : null);
        if (objectVariables.every((objectVariable, index) => objectVariable === objectVariables[0] && (objectVariable || objects[index].name === objects[0].name))) calls.push(node);
      });
      if (calls.length === 1) matches.push({ imp, spec, call: calls[0] });
    }
  }
  if (matches.length !== 1) throw new Error(`Communications root API import with (${expectedProperties.join(', ')}) use-site is ${matches.length ? 'ambiguous' : 'missing'} in ${module.key}.`);
  return matches[0];
}
function rootFunctionDefinition(module, alias, description) {
  const variable = module.exportVariables.get(alias);
  const definitions = variable?.defs.map(definition => definition.node).filter(node => node?.type === 'FunctionDeclaration') ?? [];
  if (definitions.length !== 1) throw new Error(`Expected one direct function definition for ${description}; found ${definitions.length}.`);
  return { variable, node: definitions[0] };
}
function rootFunctionContainsLiteral(node, literal) {
  let found = false;
  walk(node, current => {
    if ((current.type === 'Literal' && current.value === literal) || (current.type === 'TemplateElement' && (current.value?.cooked ?? current.value?.raw) === literal)) found = true;
  });
  return found;
}
function rootFunctionHasWorkspaceScopeProof(module, node) {
  const { variableByIdentifier } = moduleVariableMap(module);
  let proven = false;
  let hasKnowledgeGuard = false;
  const componentParameter = node.params?.[0];
  walk(node, current => {
    if (current.type === 'IfStatement' &&
        current.test?.type === 'UnaryExpression' && current.test.operator === '!' &&
        current.test.argument?.type === 'CallExpression' &&
        current.test.argument.callee?.type === 'MemberExpression' &&
        current.test.argument.callee.property?.name === 'startsWith' &&
        current.test.argument.callee.object?.type === 'Identifier' &&
        componentParameter?.type === 'Identifier' &&
        variableByIdentifier.get(current.test.argument.callee.object) === variableByIdentifier.get(componentParameter) &&
        current.test.argument.arguments?.length === 1 &&
        current.test.argument.arguments[0]?.type === 'Literal' &&
        current.test.argument.arguments[0].value === 'Knowledge/' &&
        current.consequent?.type === 'ReturnStatement' &&
        current.consequent.argument?.type === 'Literal' &&
        current.consequent.argument.value === null) hasKnowledgeGuard = true;
    if (current.type !== 'ConditionalExpression' || current.test?.type !== 'CallExpression') return;
    const test = current.test;
    const regex = test.callee?.type === 'MemberExpression' && !test.callee.computed &&
      test.callee.property?.name === 'test' && test.callee.object?.type === 'Literal'
      ? test.callee.object.regex
      : null;
    if (!regex || regex.pattern.replace(/\\/g, '') !== '^/communications/policies/internal(?:/|$)' || regex.flags !== '' ||
        test.arguments.length !== 1 || test.arguments[0].type !== 'Identifier' ||
        current.consequent?.type !== 'Literal' || current.consequent.value !== 'internal' ||
        current.alternate?.type !== 'Literal' || current.alternate.value !== 'faqs') return;
    const pathVariable = variableByIdentifier.get(test.arguments[0]);
    const definitions = pathVariable?.defs.map(definition => definition.node).filter(definition => definition?.type === 'VariableDeclarator') ?? [];
    if (definitions.length !== 1 || definitions[0].id?.type !== 'Identifier' || definitions[0].init?.type !== 'MemberExpression' ||
        definitions[0].init.property?.name !== 'pathname' || definitions[0].init.object?.type !== 'NewExpression' ||
        definitions[0].init.object.callee?.type !== 'Identifier' || definitions[0].init.object.callee.name !== 'URL' ||
        definitions[0].init.object.arguments.length !== 2 || definitions[0].init.object.arguments[1]?.type !== 'Literal' ||
        definitions[0].init.object.arguments[1].value !== 'http://nexiam.local' ||
        variableByIdentifier.get(definitions[0].id) !== pathVariable ||
        variableByIdentifier.get(test.arguments[0]) !== pathVariable) return;
    proven = true;
  });
  return proven && hasKnowledgeGuard;
}
function rootFunctionModuleCaptures(module, node) {
  const { variableByIdentifier } = moduleVariableMap(module);
  const functionVariable = node.id ? module.moduleScope.set.get(node.id.name) : null;
  const captures = new Set();
  walk(node, current => {
    if (current.type !== 'Identifier') return;
    const variable = variableByIdentifier.get(current);
    if (variable?.scope?.type === 'module' && variable !== functionVariable) captures.add(variable);
  });
  return captures;
}
function functionDefinitionForVariable(variable) {
  const definitions = variable?.defs.map(definition => definition.node).filter(node => node?.type === 'FunctionDeclaration') ?? [];
  return definitions.length === 1 ? definitions[0] : null;
}
function rootGuidePlan() {
  if (!newComponentNames.includes('CommunicationsGuideTrigger')) return null;
  const triggerKey = newComponentByName.get('CommunicationsGuideTrigger')?.key;
  if (!triggerKey) throw new Error('CommunicationsGuideTrigger root guide bridge has no selected candidate module.');
  const candidateRoot = load(candidate, nextManifest, rootKey);
  const incumbentRoot = load(incumbent, oldManifest, rootKey);
  const trigger = load(candidate, nextManifest, triggerKey);
  const resolverImport = rootCallImportsForProperties(trigger, ['component', 'url', 'props']);
  const coverageImport = rootCallImportsForProperties(trigger, ['component', 'url']);
  if (!candidateRoot.exports.has(resolverImport.spec.imported) || !candidateRoot.exports.has(coverageImport.spec.imported)) throw new Error('CommunicationsGuideTrigger root imports do not resolve to candidate app exports.');
  const resolverFunction = rootFunctionDefinition(candidateRoot, resolverImport.spec.imported, 'candidate communications resolvePageGuide');
  const coverageFunction = rootFunctionDefinition(candidateRoot, coverageImport.spec.imported, 'candidate communications getPageGuideCoverage');
  const tourEntries = Object.entries(nextManifest).filter(([, entry]) => entry.name === 'TourTriggerGlyph' && entry.file?.endsWith('.js'));
  if (tourEntries.length !== 1) throw new Error(`The selected TourTriggerGlyph provider is not unique: ${tourEntries.length}.`);
  const [tourKey] = tourEntries[0];
  const tourPeers = candidatePeerKeys(tourKey);
  if (tourPeers.length !== 1) throw new Error(`TourTriggerGlyph has ${tourPeers.length} incumbent peers.`);
  const candidateTour = load(candidate, nextManifest, tourKey);
  const candidateTourCoverage = rootCallImportsForProperties(candidateTour, ['component', 'url']);
  if (candidateRoot.exportVariables.get(candidateTourCoverage.spec.imported) !== coverageFunction.variable) {
    throw new Error('TourTriggerGlyph and CommunicationsGuideTrigger do not share one candidate page-guide coverage binding.');
  }
  const incumbentTour = load(incumbent, oldManifest, tourPeers[0]);
  const incumbentTourCoverage = rootCallImportsForProperties(incumbentTour, ['component', 'url'], oldFileToKey);
  const incumbentCoverageAlias = incumbentTourCoverage.spec.imported;
  if (!incumbentRoot.exports.has(incumbentCoverageAlias)) throw new Error('TourTriggerGlyph incumbent coverage call does not import an exported app-root binding.');
  const candidateCoverageCallShape = JSON.stringify(candidateTourCoverage.call.arguments.map(argument => rootExpressionShape(candidateTour, argument)));
  const incumbentCoverageCallShape = JSON.stringify(incumbentTourCoverage.call.arguments.map(argument => rootExpressionShape(incumbentTour, argument)));
  if (candidateCoverageCallShape !== incumbentCoverageCallShape) throw new Error('TourTriggerGlyph candidate/incumbent page-guide coverage call argument/property binding shape differs.');
  const incumbentCoverage = rootFunctionDefinition(incumbentRoot, incumbentCoverageAlias, 'incumbent page-guide coverage');
  const communicationsResolvers = candidateRoot.ast.body.filter(node =>
    node.type === 'FunctionDeclaration' &&
    rootFunctionContainsLiteral(node, 'Workspace unavailable') &&
    rootFunctionContainsLiteral(node, 'Internal procedures'),
  );
  if (communicationsResolvers.length !== 1) throw new Error(`Candidate communications resolver is ${communicationsResolvers.length ? 'ambiguous' : 'missing'}.`);
  const communicationsResolver = communicationsResolvers[0];
  const communicationHelpers = new Set();
  const { variableByIdentifier: candidateVariables } = moduleVariableMap(candidateRoot);
  walk(communicationsResolver, node => {
    if (node.type !== 'CallExpression' || node.callee.type !== 'Identifier') return;
    const variable = candidateVariables.get(node.callee);
    if (variable?.scope?.type === 'module' && variable !== candidateRoot.moduleScope.set.get(communicationsResolver.id.name) && functionDefinitionForVariable(variable)) communicationHelpers.add(variable);
  });
  const workspaceHelpers = [...communicationHelpers].filter(variable => {
    const definition = functionDefinitionForVariable(variable);
    return definition && rootFunctionHasWorkspaceScopeProof(candidateRoot, definition);
  });
  const guideBuilders = [...communicationHelpers].filter(variable => {
    const definition = functionDefinitionForVariable(variable);
    return definition && rootFunctionContainsLiteral(definition, 'communications') && rootFunctionContainsLiteral(definition, 'staff-copilot');
  });
  if (workspaceHelpers.length !== 1 || guideBuilders.length !== 1 || workspaceHelpers[0] === guideBuilders[0] || communicationHelpers.size !== 2) throw new Error('Candidate communications guide helper closure is ambiguous or has unreviewed dependencies.');
  const workspaceVariable = workspaceHelpers[0];
  const guideBuilderVariable = guideBuilders[0];
  if (rootFunctionModuleCaptures(candidateRoot, functionDefinitionForVariable(workspaceVariable)).size || rootFunctionModuleCaptures(candidateRoot, functionDefinitionForVariable(guideBuilderVariable)).size) {
    throw new Error('Candidate communications guide leaf helper unexpectedly captures app-root bindings.');
  }
  const resolverCaptures = rootFunctionModuleCaptures(candidateRoot, communicationsResolver);
  if (resolverCaptures.size !== 2 || !resolverCaptures.has(workspaceVariable) || !resolverCaptures.has(guideBuilderVariable)) throw new Error('Candidate communications resolver has an unreviewed app-root capture.');
  const coverageCaptures = rootFunctionModuleCaptures(candidateRoot, coverageFunction.node);
  const candidateCoverageLists = [...coverageCaptures].filter(variable => variable !== workspaceVariable);
  const incumbentCoverageCaptures = rootFunctionModuleCaptures(incumbentRoot, incumbentCoverage.node);
  if (coverageCaptures.size !== 2 || !coverageCaptures.has(workspaceVariable) || candidateCoverageLists.length !== 1 || incumbentCoverageCaptures.size !== 1) {
    throw new Error('Candidate/incumbent page-guide coverage capture shape is unsupported.');
  }
  const candidateCoverageList = candidateCoverageLists[0];
  const incumbentCoverageList = [...incumbentCoverageCaptures][0];
  const isMappedPageGuideList = variable => variable.defs.some(definition => {
    const node = definition.node;
    const declarators = node?.type === 'VariableDeclarator' ? [node] : node?.type === 'VariableDeclaration' ? node.declarations : [];
    return declarators.some(declarator =>
      declarator.id?.type === 'Identifier' &&
      declarator.id.name === variable.name &&
      declarator.init?.type === 'CallExpression' &&
      declarator.init.callee?.type === 'MemberExpression' &&
      declarator.init.callee.property?.name === 'map',
    );
  });
  if (!isMappedPageGuideList(candidateCoverageList) || !isMappedPageGuideList(incumbentCoverageList)) throw new Error('Candidate/incumbent guide coverage lists are not map-derived page-guide registries.');
  const oldCoveragePeers = candidatePeerKeys(tourKey);
  if (oldCoveragePeers.length !== 1 || oldCoveragePeers[0] !== tourPeers[0]) throw new Error('TourTriggerGlyph resolver peer changed during root coverage analysis.');
  const resolverReleaseAliasBase = '__nexiamCommunicationsResolvePageGuide';
  let resolverReleaseAlias = resolverReleaseAliasBase;
  let suffix = 2;
  while (incumbentRoot.exports.has(resolverReleaseAlias) || incumbentRoot.moduleScope.set.has(resolverReleaseAlias)) resolverReleaseAlias = `${resolverReleaseAliasBase}${suffix++}`;
  const candidateCoverageDirectSha = sha(directRootFunctionFingerprint(candidateRoot, coverageImport.spec.imported));
  const incumbentCoverageDirectSha = sha(directRootFunctionFingerprint(incumbentRoot, incumbentCoverageAlias));
  const candidateResolverDirectSha = sha(directRootFunctionFingerprint(candidateRoot, resolverImport.spec.imported));
  rootGuideAliasOverrides.set(coverageImport.spec.imported, {
    incumbentAlias: incumbentCoverageAlias,
    releaseAlias: incumbentCoverageAlias,
    candidateRootClosureSha256: sha(rootBindingFingerprint(candidateRoot, nextManifest, coverageImport.spec.imported)),
    incumbentRootClosureSha256: sha(rootBindingFingerprint(incumbentRoot, oldManifest, incumbentCoverageAlias)),
    resolution: 'communications-coverage-helper-with-selected-consumer-peer-proof',
    consumerProof: {
      candidateConsumer: tourKey,
      incumbentConsumer: tourPeers[0],
      candidateExport: candidateTourCoverage.spec.imported,
      incumbentExport: incumbentCoverageAlias,
      candidateUseSiteSha256: sha(candidateCoverageCallShape),
      incumbentUseSiteSha256: sha(incumbentCoverageCallShape),
      candidateDirectFunctionSha256: candidateCoverageDirectSha,
      incumbentDirectFunctionSha256: incumbentCoverageDirectSha,
    },
  });
  if (candidateTourCoverage.spec.imported !== coverageImport.spec.imported) rootGuideAliasOverrides.set(candidateTourCoverage.spec.imported, rootGuideAliasOverrides.get(coverageImport.spec.imported));
  rootGuideAliasOverrides.set(resolverImport.spec.imported, {
    incumbentAlias: null,
    releaseAlias: resolverReleaseAlias,
    candidateRootClosureSha256: sha(rootBindingFingerprint(candidateRoot, nextManifest, resolverImport.spec.imported)),
    incumbentRootClosureSha256: null,
    resolution: 'communications-resolver-grafted-to-incumbent-page-guide-fallback',
    consumerProof: {
      candidateConsumer: triggerKey,
      candidateExport: resolverImport.spec.imported,
      candidateLocal: resolverImport.spec.local,
      candidateUseSiteSha256: consumerUseFingerprint(trigger, resolverImport.spec.local),
      candidateDirectFunctionSha256: candidateResolverDirectSha,
    },
  });
  const oldCoverageFunctionVariable = incumbentCoverage.variable;
  const oldResolverFunctions = incumbentRoot.ast.body.filter(node => {
    if (node.type !== 'FunctionDeclaration') return false;
    const captures = rootFunctionModuleCaptures(incumbentRoot, node);
    if (!captures.has(oldCoverageFunctionVariable)) return false;
    const functionCalls = new Set();
    walk(node, current => {
      if (current.type !== 'CallExpression' || current.callee.type !== 'Identifier') return;
      const variable = moduleVariableMap(incumbentRoot).variableByIdentifier.get(current.callee);
      if (variable?.scope?.type === 'module' && functionDefinitionForVariable(variable) && rootFunctionContainsLiteral(functionDefinitionForVariable(variable), 'Applicant/ReleaseDay')) functionCalls.add(variable);
    });
    return functionCalls.size === 1;
  });
  if (oldResolverFunctions.length !== 1 || oldResolverFunctions[0].params.length !== 3) throw new Error(`Incumbent ApplicationRoot page-guide resolver is ${oldResolverFunctions.length ? 'ambiguous' : 'missing'} or has an unsupported signature.`);
  return {
    candidateRoot,
    incumbentRoot,
    triggerKey,
    candidateCoverageAlias: coverageImport.spec.imported,
    incumbentCoverageAlias,
    candidateCoverageFunction: coverageFunction.node,
    incumbentCoverageFunction: incumbentCoverage.node,
    candidateCoverageList,
    incumbentCoverageList,
    workspaceVariable,
    workspaceFunction: functionDefinitionForVariable(workspaceVariable),
    guideBuilderVariable,
    guideBuilderFunction: functionDefinitionForVariable(guideBuilderVariable),
    communicationsResolver,
    communicationsResolverVariable: candidateRoot.moduleScope.set.get(communicationsResolver.id.name),
    resolverReleaseAlias,
    candidateResolverFunction: resolverFunction.node,
    candidateResolverAlias: resolverImport.spec.imported,
    candidateResolverVariable: resolverFunction.variable,
    incumbentCoverageVariable: incumbentCoverage.variable,
    candidateCoverageVariable: coverageFunction.variable,
    incumbentResolverFunction: oldResolverFunctions[0],
    incumbentResolverVariable: incumbentRoot.moduleScope.set.get(oldResolverFunctions[0].id.name),
    candidateRootAliasClosureHashes: {
      resolver: rootGuideAliasOverrides.get(resolverImport.spec.imported).candidateRootClosureSha256,
      coverage: rootGuideAliasOverrides.get(coverageImport.spec.imported).candidateRootClosureSha256,
    },
    incumbentRootAliasClosureHash: rootGuideAliasOverrides.get(coverageImport.spec.imported).incumbentRootClosureSha256,
  };
}
function pair(candidateKey, oldKey, stack = [], requiredExports = null, consumerContext = null) {
  const requiredKey = requiredExports === null ? '*' : [...new Set(requiredExports)].sort().join(',');
  const id = `${candidateKey}\n${oldKey}\n${requiredKey}`;
  if (pairs.has(id)) return pairs.get(id);
  if (stack.includes(id)) throw new Error(`Static import cycle prevents semantic proof: ${[...stack, id].join(' -> ')}`);
  const next = load(candidate, nextManifest, candidateKey);
  const old = load(incumbent, oldManifest, oldKey);
  if (candidateKey === rootKey && oldKey === rootKey) {
    const result = { next, old, aliasMap: semanticRootExports(next, old, requiredExports, consumerContext), mappings: [] };
    pairs.set(id, result);
    return result;
  }
  const layoutName = next.entry.src?.endsWith('/ApplicantLayout.svelte')
    ? 'ApplicantLayout'
    : next.entry.src?.endsWith('/StaffLayout.svelte')
      ? 'StaffLayout'
      : ['ApplicantLayout', 'StaffLayout'].includes(next.entry.name)
        ? next.entry.name
        : null;
  if (layoutName) {
    const peers = candidatePeerKeys(candidateKey);
    if (peers.length !== 1 || peers[0] !== oldKey) throw new Error(`Preserved layout ${candidateKey} has ${peers.length} incumbent peers or selected ${oldKey} unexpectedly.`);
    const aliasMap = new Map();
    if (requiredExports === null) {
      if (JSON.stringify([...next.exports.keys()].sort()) !== JSON.stringify([...old.exports.keys()].sort())) throw new Error(`Preserved layout namespace ABI changed: ${candidateKey}`);
      for (const alias of next.exports.keys()) aliasMap.set(alias, alias);
    } else {
      for (const alias of new Set(requiredExports)) {
        if (!next.exports.has(alias) || !old.exports.has(alias)) throw new Error(`Preserved layout requested export ${alias} is missing from candidate or incumbent ${candidateKey}.`);
        aliasMap.set(alias, alias);
      }
    }
    const result = { next, old, aliasMap, mappings: [], preservedLayout: true };
    pairs.set(id, result);
    return result;
  }
  const ownedModule = targets.includes(candidateKey) || ownedNames.includes(next.entry.name) || candidateKey === rootKey;
  const originContext = consumerContext ?? (explicitlySelectedSource(candidateKey) ? { candidatePage: candidateKey, chain: [] } : null);
  const semanticExports = ownedModule || requiredExports === null ? null : [...new Set(requiredExports)];
  const nextClosure = consumedModuleClosure(next, semanticExports);
  if (!ownedModule && JSON.stringify(moduleImportIdentities(next, nextManifest, nextFileToKey)) !== JSON.stringify(moduleImportIdentities(old, oldManifest, oldFileToKey))) {
    throw new Error(`Unowned module import/side-effect closure differs: ${candidateKey} / ${oldKey}`);
  }
  const aliasMap = new Map();
  const mappings = [];
  const oldImportKeys = old.imports.map(imp => {
    const asset = imp.source.startsWith('./') ? `assets/${imp.source.slice(2)}` : null;
    const key = asset ? oldFileToKey.get(asset) : null;
    if (!key) throw new Error(`Unmapped incumbent import ${imp.source} in ${oldKey}`);
    return key;
  });
  for (const imp of next.imports) {
    const candidateAsset = imp.source.startsWith('./') ? `assets/${imp.source.slice(2)}` : null;
    const dependencyKey = candidateAsset ? nextFileToKey.get(candidateAsset) : null;
    if (!dependencyKey) throw new Error(`Unmapped static import ${imp.source} in ${candidateKey}`);
    if (newSelectedKeys.includes(dependencyKey)) {
      if (!ownedModule) throw new Error(`Unowned provider ${candidateKey} imports a new owned module ${dependencyKey}.`);
      const provider = load(candidate, nextManifest, dependencyKey);
      for (const spec of imp.specifiers) {
        const exists = spec.imported === '*' || provider.exports.has(spec.imported);
        if (!exists) throw new Error(`New explicitly selected component ${dependencyKey} lacks imported export ${spec.imported} required by ${candidateKey}.`);
        if (spec.type === 'ImportSpecifier') aliasMap.set(spec.node.imported, spec.imported);
      }
      mappings.push({ candidateKey: dependencyKey, incumbentKey: null, newOwnedProvider: true, bindings: imp.specifiers.map(spec => ({ name: spec.imported, mapsTo: spec.imported })) });
      continue;
    }
    let peers = candidatePeerKeys(dependencyKey);
    if (dependencyKey === rootKey) peers = [rootKey];
    if (targets.includes(dependencyKey)) peers = [dependencyKey];
    if (ownedNames.includes(nextManifest[dependencyKey]?.name)) {
      peers = Object.entries(oldManifest).filter(([, entry]) => entry.name === nextManifest[dependencyKey].name && entry.file?.endsWith('.js')).map(([key]) => key);
    }
    if (!ownedModule) peers = peers.filter(peer => oldImportKeys.includes(peer));
    if (newSelectedKeys.includes(dependencyKey) || !peers.length) throw new Error(`No explicitly adopted incumbent provider for ${candidateKey} -> ${dependencyKey}`);
    const selectedSpecs = ownedModule || semanticExports === null
      ? imp.specifiers
      : imp.specifiers.filter(spec => nextClosure.imports.has(spec.local));
    const childRequired = selectedSpecs.some(spec => spec.imported === '*')
      ? null
      : selectedSpecs.map(spec => spec.imported);
    const matches = [];
    for (const oldDependencyKey of peers) {
      try {
        const childContext = originContext
          ? { ...originContext, chain: [...originContext.chain, { module: candidateKey, dependency: dependencyKey, source: imp.source, bindings: selectedSpecs.map(spec => importUsageEvidence(next, spec)) }] }
          : null;
        const provider = pair(dependencyKey, oldDependencyKey, [...stack, id], childRequired, childContext);
        const valid = selectedSpecs.every(spec => spec.imported === '*'
          ? provider.preservedLayout || JSON.stringify([...provider.next.exports.keys()].sort()) === JSON.stringify([...provider.old.exports.keys()].sort())
          : spec.imported === 'default'
            ? provider.preservedLayout
              ? provider.aliasMap.has('default')
              : provider.old.exports.has('default')
            : provider.aliasMap.has(spec.imported));
        if (valid) matches.push({ key: oldDependencyKey, provider });
      } catch (error) {
        if (peers.length === 1) throw error;
      }
    }
    if (matches.length !== 1) throw new Error(`Import provider ${dependencyKey} is ${matches.length ? 'ambiguous' : 'unproven'} from ${candidateKey}: requested bindings ${selectedSpecs.map(spec => `${spec.type}:${spec.imported}`).join(', ')}`);
    const { key: incumbentKey, provider } = matches[0];
    for (const spec of selectedSpecs) if (spec.type === 'ImportSpecifier') aliasMap.set(spec.node.imported, provider.aliasMap.get(spec.imported));
    mappings.push({ candidateKey: dependencyKey, incumbentKey, bindings: selectedSpecs.map(spec => ({ name: spec.imported, mapsTo: spec.imported === 'default' || spec.imported === '*' ? spec.imported : provider.aliasMap.get(spec.imported) })) });
  }
  const ownedComponent = ownedNames.includes(next.entry.name);
  if (ownedComponent && JSON.stringify([...next.exports.keys()].sort()) !== JSON.stringify([...old.exports.keys()].sort())) throw new Error(`Updated shared component exports changed for ${candidateKey}`);
  if (ownedModule) {
    const result = { next, old, aliasMap: new Map([...next.exports.keys()].filter(alias => old.exports.has(alias)).map(alias => [alias, alias])), mappings };
    pairs.set(id, result);
    return result;
  }
  const candidateExports = semanticExports === null ? [...next.exports.keys()] : semanticExports;
  const exports = new Map();
  const oldRequiredExports = [];
  for (const candidateAlias of candidateExports) {
    if (!next.exports.has(candidateAlias)) throw new Error(`Candidate module ${candidateKey} lacks consumed export ${candidateAlias}`);
    const candidateClosure = consumedModuleClosure(next, [candidateAlias]);
    const candidateBody = projectModuleBody(next, candidateClosure);
    const fingerprint = exportedBindingFingerprint(next, next.exports.get(candidateAlias), nextManifest, candidateAlias, aliasMap, candidateBody);
    if (!fingerprint) throw new Error(`Cannot fingerprint consumed export ${candidateAlias} in ${candidateKey}`);
    const matches = [];
    for (const oldAlias of old.exports.keys()) {
      try {
        const oldClosureForExport = consumedModuleClosure(old, [oldAlias]);
        const oldBody = projectModuleBody(old, oldClosureForExport);
        const oldFingerprint = exportedBindingFingerprint(old, old.exports.get(oldAlias), oldManifest, oldAlias, new Map(), oldBody);
        if (oldFingerprint === fingerprint) matches.push(oldAlias);
      } catch {
        // Unsupported unrelated exports are not candidates for a consumed binding.
      }
    }
    const oldAlias = matches.includes(candidateAlias) ? candidateAlias : matches.length === 1 ? matches[0] : null;
    if (!oldAlias) throw new Error(`Consumed export ${candidateAlias} has no unique semantic incumbent binding in ${oldKey}`);
    exports.set(candidateAlias, oldAlias);
    oldRequiredExports.push(oldAlias);
  }
  const oldClosure = consumedModuleClosure(old, oldRequiredExports);
  const nextProjection = projectModuleBody(next, nextClosure);
  const oldProjection = projectModuleBody(old, oldClosure);
  const nextShapes = normalizedShapes(next, nextManifest, aliasMap, nextProjection);
  const oldShapes = normalizedShapes(old, oldManifest, new Map(), oldProjection);
  if (JSON.stringify(nextShapes) !== JSON.stringify(oldShapes)) {
    const structuralDiffs = (candidateValue, incumbentValue, prefix = '', output = []) => {
      if (output.length >= 24) return output;
      const candidateKind = Array.isArray(candidateValue) ? 'array' : typeof candidateValue;
      const incumbentKind = Array.isArray(incumbentValue) ? 'array' : typeof incumbentValue;
      if (candidateKind !== incumbentKind || candidateValue === null || incumbentValue === null || candidateKind !== 'object' && candidateKind !== 'array') {
        if (JSON.stringify(candidateValue) !== JSON.stringify(incumbentValue)) output.push({
          path: prefix || '/',
          candidate: JSON.stringify(candidateValue)?.slice(0, 360) ?? null,
          incumbent: JSON.stringify(incumbentValue)?.slice(0, 360) ?? null,
        });
        return output;
      }
      if (candidateKind === 'array') {
        if (candidateValue.length !== incumbentValue.length) output.push({ path: `${prefix}/length`, candidate: candidateValue.length, incumbent: incumbentValue.length });
        for (let index = 0; index < Math.min(candidateValue.length, incumbentValue.length) && output.length < 24; index += 1) structuralDiffs(candidateValue[index], incumbentValue[index], `${prefix}/${index}`, output);
        return output;
      }
      const keys = new Set([...Object.keys(candidateValue), ...Object.keys(incumbentValue)]);
      for (const key of keys) {
        if (output.length >= 24) break;
        if (!(key in candidateValue) || !(key in incumbentValue)) {
          output.push({ path: `${prefix}/${key}`, candidate: key in candidateValue ? JSON.stringify(candidateValue[key])?.slice(0, 360) : null, incumbent: key in incumbentValue ? JSON.stringify(incumbentValue[key])?.slice(0, 360) : null });
        } else structuralDiffs(candidateValue[key], incumbentValue[key], `${prefix}/${key}`, output);
      }
      return output;
    };
    const candidateShapeHashes = nextShapes.map(shape => sha(shape));
    const incumbentShapeHashes = oldShapes.map(shape => sha(shape));
    const differingStatements = [];
    for (let index = 0; index < Math.max(candidateShapeHashes.length, incumbentShapeHashes.length) && differingStatements.length < 16; index += 1) {
      if (candidateShapeHashes[index] !== incumbentShapeHashes[index]) {
        differingStatements.push({
          index,
          candidateSha256: candidateShapeHashes[index] ?? null,
          incumbentSha256: incumbentShapeHashes[index] ?? null,
          structuralDiffs: nextShapes[index] && oldShapes[index] ? structuralDiffs(JSON.parse(nextShapes[index]), JSON.parse(oldShapes[index])) : [],
        });
      }
    }
    const candidatePage = consumerContext?.candidatePage ?? (targets.includes(candidateKey) ? candidateKey : null);
    throw new Error(`Consumed export or module side-effect semantics differ: ${candidateKey} / ${oldKey}; diagnostic=${JSON.stringify({
      candidatePage,
      transitiveImportChain: consumerContext?.chain ?? [],
      requestedExports: requiredExports,
      selectedCandidateExports: candidateExports,
      matchedIncumbentExports: oldRequiredExports,
      candidateClosure: { variableCount: nextClosure.variables.size, imports: [...nextClosure.imports] },
      incumbentClosure: { variableCount: oldClosure.variables.size, imports: [...oldClosure.imports] },
      providerMappings: mappings,
      candidateModuleSha256: sha(next.text),
      incumbentModuleSha256: sha(old.text),
      candidateProjectionSha256: sha(JSON.stringify(candidateShapeHashes)),
      incumbentProjectionSha256: sha(JSON.stringify(incumbentShapeHashes)),
      projectionLengths: { candidate: nextShapes.length, incumbent: oldShapes.length },
      differingStatements,
    })}`);
  }
  const result = { next, old, aliasMap: exports, mappings };
  pairs.set(id, result);
  return result;
}
const communicationsRootGuidePlan = rootGuidePlan();
const rootPair = pair(rootKey, rootKey, [], ['B']);
if (!rootPair.old.exports.has('B') || !rootPair.next.exports.has('B')) throw new Error('Retained incumbent Button root contract is missing.');
rootPair.aliasMap.set('B', 'B');

// Resolve every selected existing component by exact src first, then unique
// manifest name. No name-wide ownership or discovery is allowed.
const ownedPairs = new Map();
for (const key of [...targets, ...ownedNames.flatMap(name => {
  const matches = Object.entries(nextManifest).filter(([, entry]) => entry.name === name && entry.file?.endsWith('.js')).map(([entryKey]) => entryKey);
  if (matches.length !== 1) throw new Error(`OWNED_COMPONENT_NAMES entry ${name} must resolve to exactly one candidate module; found ${matches.length}`);
  return matches;
})]) {
  if (ownedPairs.has(key)) continue;
  const peers = candidatePeerKeys(key);
  if (peers.length !== 1) throw new Error(`Owned module ${key} needs exactly one incumbent src/name match; found ${peers.length}`);
  const result = pair(key, peers[0]);
  if (ownedNames.includes(nextManifest[key].name) && JSON.stringify([...result.next.exports.keys()].sort()) !== JSON.stringify([...result.old.exports.keys()].sort())) throw new Error(`Shared component ABI changed: ${key}`);
  ownedPairs.set(key, result);
}
for (const key of newTargets) {
  const entry = nextManifest[key];
  if (!entry.src || !/(Pages\/Messages\/GovernanceMessageWorkspace|OfficeCoordinationWorkspace)\.svelte$/.test(entry.src)) throw new Error(`NEW_TARGET_KEYS may only select the approved new communications pages: ${key}`);
}
const routeOnlyTransformed = new Map();
const routeOnlyEvidence = {};
function routeOnlyMatch(value) {
  for (const mapping of routeOnlyMappings) {
    for (const [prefix, kind] of [[mapping.to, 'canonical'], [mapping.from, 'source']]) {
      if (!value.startsWith(prefix)) continue;
      const suffix = value.slice(prefix.length);
      if (suffix === '' || suffix.startsWith('?') || suffix.startsWith('#')) {
        return { kind, canonical: `${mapping.to}${suffix}`, mapping };
      }
    }
  }
  return null;
}
function staticRouteValues(module) {
  const values = [];
  walk(module.ast, node => {
    if (node.type === 'Literal' && typeof node.value === 'string') values.push({ node, kind: 'literal', value: node.value });
    if (node.type === 'TemplateElement') {
      const value = node.value?.cooked ?? node.value?.raw;
      if (typeof value === 'string') values.push({ node, kind: 'template', value });
    }
  });
  return values;
}
function normalizedRouteAst(ast) {
  function normalize(node, parent = null, property = '') {
    if (typeof node === 'bigint') return { bigint: String(node) };
    if (node === null || typeof node !== 'object') return node;
    if (Array.isArray(node)) return node.map(value => normalize(value, parent, property));
    if (node.type === 'Literal' && typeof node.value === 'string') {
      const match = routeOnlyMatch(node.value);
      return match ? { type: 'Literal', value: `ROUTE:${match.canonical}` } : { type: 'Literal', value: node.value };
    }
    if (node.type === 'TemplateElement') {
      const value = node.value?.cooked ?? node.value?.raw ?? '';
      const match = routeOnlyMatch(value);
      if (match) return { type: 'TemplateElement', value: { cooked: `ROUTE:${match.canonical}`, raw: `ROUTE:${match.canonical}` }, tail: node.tail };
    }
    const output = {};
    for (const [key, value] of Object.entries(node)) {
      if (['start', 'end', 'range', 'loc', 'raw'].includes(key)) continue;
      output[key] = normalize(value, node, key);
    }
    return output;
  }
  return JSON.stringify(normalize(ast));
}
for (const key of routeOnlyTargets) {
  const baselineEntry = oldManifest[key];
  const candidateEntry = nextManifest[key];
  if (Object.values(oldManifest).filter(entry => entry.file === baselineEntry.file).length !== 1) throw new Error(`Route-only incumbent module is shared by multiple manifest entries: ${key}`);
  const old = load(incumbent, oldManifest, key);
  const next = load(candidate, nextManifest, key);
  const oldValues = staticRouteValues(old);
  const nextValues = staticRouteValues(next).map(item => item.value);
  const oldRouteValues = oldValues.map(item => ({ ...item, match: routeOnlyMatch(item.value) })).filter(item => item.match);
  if (!oldRouteValues.length) throw new Error(`Route-only target ${key} has no approved route literal; zero replacements are not a canonical proof.`);
  const expectedCandidateCounts = new Map();
  for (const item of oldRouteValues) expectedCandidateCounts.set(item.match.canonical, (expectedCandidateCounts.get(item.match.canonical) ?? 0) + 1);
  const candidateRouteCounts = new Map();
  for (const value of nextValues) {
    const match = routeOnlyMatch(value);
    if (match?.kind === 'canonical') candidateRouteCounts.set(match.canonical, (candidateRouteCounts.get(match.canonical) ?? 0) + 1);
  }
  for (const [value, count] of expectedCandidateCounts) if ((candidateRouteCounts.get(value) ?? 0) < count) throw new Error(`Candidate counterpart for route-only target ${key} does not prove ${count} canonical URI occurrence(s) for ${value}.`);
  const edits = [];
  const replacements = [];
  for (const item of oldRouteValues) {
    if (item.match.kind !== 'source') continue;
    const replacement = item.match.canonical;
    const text = item.kind === 'literal'
      ? JSON.stringify(replacement)
      : `${item.match.mapping.to}${item.node.value.raw.slice(item.match.mapping.from.length)}`;
    edits.push({ start: item.node.start, end: item.node.end, text });
    replacements.push({ kind: item.kind, from: item.value, to: replacement, start: item.node.start, end: item.node.end });
  }
  if (!replacements.length) {
    const provenCanonical = oldRouteValues.some(item => item.match.kind === 'canonical') &&
      [...expectedCandidateCounts].every(([value, count]) => oldValues.filter(item => item.value === value).length >= count);
    if (!provenCanonical) throw new Error(`Route-only target ${key} has no replacements and no incumbent-canonical proof.`);
  }
  let text = old.text;
  for (const edit of edits.sort((a, b) => b.start - a.start)) text = text.slice(0, edit.start) + edit.text + text.slice(edit.end);
  const beforeAstEvidence = sha(normalizedRouteAst(old.ast));
  const afterAst = parse(text);
  const afterAstEvidence = sha(normalizedRouteAst(afterAst));
  if (beforeAstEvidence !== afterAstEvidence) throw new Error(`Route-only transformation changed non-route AST semantics in ${key}.`);
  routeOnlyTransformed.set(key, text);
  routeOnlyEvidence[key] = {
    candidateFile: candidateEntry.file,
    candidateSha256: sha(fs.readFileSync(path.join(candidate, candidateEntry.file))),
    incumbentFile: baselineEntry.file,
    sourceSha256: sha(old.text),
    releaseSourceSha256: sha(text),
    normalizedAstBeforeSha256: beforeAstEvidence,
    normalizedAstAfterSha256: afterAstEvidence,
    replacements,
    alreadyCanonicalProofs: oldRouteValues.filter(item => item.match.kind === 'canonical').map(item => ({ kind: item.kind, value: item.value })),
  };
}

const fileSuffix = file => file.replace(/(?=\.js$)/, suffix);
const rootOld = oldManifest[rootKey];
const rootNew = nextManifest[rootKey];
const versionedOld = new Map();
for (const entry of Object.values(oldManifest)) if (entry.file?.endsWith('.js')) versionedOld.set(entry.file, `assets/${path.basename(fileSuffix(entry.file))}`);
const stagedByKey = new Map();
const ownedFiles = new Set();
for (const [key, result] of ownedPairs) {
  const file = `assets/${path.basename(fileSuffix(result.old.entry.file))}`;
  stagedByKey.set(key, file);
  ownedFiles.add(result.old.entry.file);
}
const newFileByKey = new Map(newSelectedKeys.map(key => [key, `assets/${path.basename(fileSuffix(nextManifest[key].file))}`]));
for (const file of newFileByKey.values()) {
  if (usedVersionedFiles.has(file)) throw new Error(`New selected module release path collides with another emitted asset: ${file}`);
  usedVersionedFiles.add(file);
}
function transformOwned(key, pairResult) {
  const { next } = pairResult;
  const edits = [];
  const imports = [];
  const actualCandidateImports = [];
  const evidence = [];
  for (const imp of next.imports) {
    const candidateAsset = imp.source.startsWith('./') ? `assets/${imp.source.slice(2)}` : null;
    const providerKey = candidateAsset ? nextFileToKey.get(candidateAsset) : null;
    if (!providerKey) throw new Error(`Unmapped import ${imp.source} in owned ${key}`);
    if (newSelectedKeys.includes(providerKey)) {
      const provider = load(candidate, nextManifest, providerKey);
      for (const spec of imp.specifiers) if (spec.imported !== '*' && !provider.exports.has(spec.imported)) throw new Error(`New owned module ${providerKey} lacks imported export ${spec.imported} required by ${key}.`);
      const releasePath = newFileByKey.get(providerKey);
      if (!releasePath) throw new Error(`No staged output path for new owned provider ${providerKey}`);
      const defaults = imp.specifiers.filter(spec => spec.type === 'ImportDefaultSpecifier').map(spec => spec.local);
      const namespaces = imp.specifiers.filter(spec => spec.type === 'ImportNamespaceSpecifier').map(spec => `* as ${spec.local}`);
      const named = imp.specifiers.filter(spec => spec.type === 'ImportSpecifier').map(spec => spec.imported === spec.local ? spec.imported : `${spec.imported} as ${spec.local}`);
      const clause = namespaces.length ? [...defaults, ...namespaces].join(',') : [...defaults, named.length ? `{${named.join(',')}}` : ''].filter(Boolean).join(',');
      const relative = `./${path.basename(releasePath)}`;
      edits.push({ start: imp.node.start, end: imp.node.end, text: clause ? `import ${clause} from ${JSON.stringify(relative)};` : `import${JSON.stringify(relative)};` });
      if (!imports.includes(providerKey)) imports.push(providerKey);
      if (!actualCandidateImports.includes(providerKey)) actualCandidateImports.push(providerKey);
      evidence.push({ candidateDependency: providerKey, incumbentDependency: null, newOwnedProvider: true, bindings: imp.specifiers.map(spec => ({ candidate: spec.imported, incumbent: spec.imported })) });
      continue;
    }
    let peers = candidatePeerKeys(providerKey);
    if (providerKey === rootKey) peers = [rootKey];
    if (ownedPairs.has(providerKey)) peers = [ownedPairs.get(providerKey).old.key];
    if (!peers.length) throw new Error(`No semantic incumbent candidate for dependency ${providerKey} from ${key}`);
    const valid = [];
    for (const oldKey of peers) {
      try {
        const neededExports = imp.specifiers.some(spec => spec.imported === '*') ? null : imp.specifiers.map(spec => spec.imported);
        const importContext = { candidatePage: key, chain: [{ module: key, dependency: providerKey, source: imp.source, bindings: imp.specifiers.map(spec => importUsageEvidence(next, spec)) }] };
        const resolved = pair(providerKey, oldKey, [], neededExports, importContext);
        const okay = imp.specifiers.every(spec => spec.imported === '*' ? JSON.stringify([...resolved.next.exports.keys()].sort()) === JSON.stringify([...resolved.old.exports.keys()].sort()) : spec.imported === 'default' ? resolved.old.exports.has('default') : resolved.aliasMap.has(spec.imported));
        if (okay) valid.push({ oldKey, resolved });
      } catch (error) { if (peers.length === 1) throw error; }
    }
    if (valid.length !== 1) throw new Error(`Dependency mapping for ${key} -> ${providerKey} is ${valid.length ? 'ambiguous' : 'unproven'}`);
    const { oldKey, resolved } = valid[0];
    const releasePath = stagedByKey.get(oldKey) ?? versionedOld.get(oldManifest[oldKey].file);
    if (!releasePath) throw new Error(`Missing staged incumbent provider path for ${oldKey}`);
    const defaults = imp.specifiers.filter(spec => spec.type === 'ImportDefaultSpecifier').map(spec => spec.local);
    const namespaces = imp.specifiers.filter(spec => spec.type === 'ImportNamespaceSpecifier').map(spec => `* as ${spec.local}`);
    const named = imp.specifiers.filter(spec => spec.type === 'ImportSpecifier').map(spec => {
      const oldName = resolved.aliasMap.get(spec.imported);
      if (!oldName) throw new Error(`Unsupported import ABI ${spec.imported} from ${providerKey}`);
      return oldName === spec.local ? oldName : `${oldName} as ${spec.local}`;
    });
    const clause = namespaces.length ? [...defaults, ...namespaces].join(',') : [...defaults, named.length ? `{${named.join(',')}}` : ''].filter(Boolean).join(',');
    const relative = `./${path.basename(releasePath)}`;
    edits.push({ start: imp.node.start, end: imp.node.end, text: clause ? `import ${clause} from ${JSON.stringify(relative)};` : `import${JSON.stringify(relative)};` });
    if (!imports.includes(oldKey)) imports.push(oldKey);
    if (!actualCandidateImports.includes(providerKey)) actualCandidateImports.push(providerKey);
    evidence.push({ candidateDependency: providerKey, incumbentDependency: oldKey, bindings: imp.specifiers.map(spec => ({ candidate: spec.imported, incumbent: spec.imported === 'default' || spec.imported === '*' ? spec.imported : resolved.aliasMap.get(spec.imported) })) });
  }
  const expected = [...new Set(next.entry.imports ?? [])].sort();
  if (JSON.stringify(expected) !== JSON.stringify([...new Set(actualCandidateImports)].sort())) throw new Error(`Manifest/static import mismatch for ${key}`);
  let text = next.text;
  for (const edit of edits.sort((a, b) => b.start - a.start)) text = text.slice(0, edit.start) + edit.text + text.slice(edit.end);
  return { text, imports: [...new Set(imports)].sort(), evidence };
}
const transformed = new Map();
for (const [key, pairResult] of ownedPairs) transformed.set(key, transformOwned(key, pairResult));
for (const key of newSelectedKeys) {
  const next = load(candidate, nextManifest, key);
  if (newComponentKeys.includes(key)) {
    const expectedSource = 'resources/js/Components/kit/Walkthrough/CommunicationsGuideTrigger.svelte';
    if (next.entry.src && next.entry.src !== expectedSource) throw new Error(`NEW_COMPONENT_NAMES source key changed unexpectedly: ${next.entry.src}`);
    if (next.entry.dynamicImports?.length || next.entry.css?.length || next.entry.assets?.length) throw new Error(`New selected component ${key} has an unreviewed dynamic/CSS/asset closure.`);
  }
  // New pages are copied only when every module import maps to a single
  // incumbent provider and each requested binding is ABI-proven.
  const edits = [];
  const importProviders = [];
  const candidateImportKeys = [];
  const evidence = [];
  for (const imp of next.imports) {
    const asset = imp.source.startsWith('./') ? `assets/${imp.source.slice(2)}` : null;
    const dep = asset ? nextFileToKey.get(asset) : null;
    if (!dep) throw new Error(`New selected module ${key} has unsupported import ${imp.source}`);
    if (newSelectedKeys.includes(dep)) {
      if (dep === key) throw new Error(`New selected module ${key} has a self import.`);
      const providerEntry = load(candidate, nextManifest, dep);
      for (const spec of imp.specifiers) if (spec.imported !== '*' && !providerEntry.exports.has(spec.imported)) throw new Error(`New selected dependency ${dep} lacks imported export ${spec.imported} required by ${key}.`);
      const provider = newFileByKey.get(dep);
      if (!provider) throw new Error(`No versioned output path for new selected dependency ${dep}.`);
      const defaults = imp.specifiers.filter(spec => spec.type === 'ImportDefaultSpecifier').map(spec => spec.local);
      const namespaces = imp.specifiers.filter(spec => spec.type === 'ImportNamespaceSpecifier').map(spec => `* as ${spec.local}`);
      const named = imp.specifiers.filter(spec => spec.type === 'ImportSpecifier').map(spec => spec.imported === spec.local ? spec.imported : `${spec.imported} as ${spec.local}`);
      const clause = namespaces.length ? [...defaults, ...namespaces].join(',') : [...defaults, named.length ? `{${named.join(',')}}` : ''].filter(Boolean).join(',');
      const relative = `./${path.basename(provider)}`;
      edits.push({ start: imp.node.start, end: imp.node.end, text: clause ? `import ${clause} from ${JSON.stringify(relative)};` : `import${JSON.stringify(relative)};` });
      importProviders.push(dep);
      candidateImportKeys.push(dep);
      evidence.push({ candidateDependency: dep, incumbentDependency: null, newSelectedDependency: true, bindings: imp.specifiers.map(spec => ({ candidate: spec.imported, release: spec.imported })) });
      continue;
    }
    let peers = candidatePeerKeys(dep);
    if (ownedPairs.has(dep)) peers = [ownedPairs.get(dep).old.key];
    if (dep === rootKey) peers = [rootKey];
    if (peers.length !== 1) throw new Error(`New component ${key} dependency ${dep} has ${peers.length} incumbent providers`);
    const neededExports = imp.specifiers.some(spec => spec.imported === '*') ? null : imp.specifiers.map(spec => spec.imported);
    const importContext = { candidatePage: key, chain: [{ module: key, dependency: dep, source: imp.source, bindings: imp.specifiers.map(spec => importUsageEvidence(next, spec)) }] };
    const resolved = pair(dep, peers[0], [], neededExports, importContext);
    const defaults = imp.specifiers.filter(spec => spec.type === 'ImportDefaultSpecifier').map(spec => spec.local);
    const namespaces = imp.specifiers.filter(spec => spec.type === 'ImportNamespaceSpecifier').map(spec => `* as ${spec.local}`);
    const named = imp.specifiers.filter(spec => spec.type === 'ImportSpecifier').map(spec => {
      const name = resolved.aliasMap.get(spec.imported);
      if (!name) throw new Error(`New component ${key} needs unsupported ABI ${spec.imported} from ${dep}`);
      return name === spec.local ? name : `${name} as ${spec.local}`;
    });
    const provider = stagedByKey.get(peers[0]) ?? versionedOld.get(oldManifest[peers[0]].file);
    if (!provider) throw new Error(`No incumbent provider is staged for ${dep}`);
    const clause = namespaces.length ? [...defaults, ...namespaces].join(',') : [...defaults, named.length ? `{${named.join(',')}}` : ''].filter(Boolean).join(',');
    edits.push({ start: imp.node.start, end: imp.node.end, text: clause ? `import ${clause} from ${JSON.stringify(`./${path.basename(provider)}`)};` : `import${JSON.stringify(`./${path.basename(provider)}`)};` });
    importProviders.push(peers[0]);
    candidateImportKeys.push(dep);
    evidence.push({ candidateDependency: dep, incumbentDependency: peers[0], bindings: imp.specifiers.map(spec => ({ candidate: spec.imported, incumbent: spec.imported === 'default' || spec.imported === '*' ? spec.imported : resolved.aliasMap.get(spec.imported) })) });
  }
  const expectedImports = [...new Set(next.entry.imports ?? [])].sort();
  if (JSON.stringify(expectedImports) !== JSON.stringify([...new Set(candidateImportKeys)].sort())) throw new Error(`Manifest/static import mismatch for new component ${key}`);
  let text = next.text;
  for (const edit of edits.sort((a, b) => b.start - a.start)) text = text.slice(0, edit.start) + edit.text + text.slice(edit.end);
  transformed.set(key, { text, imports: [...new Set(importProviders)].sort(), evidence });
}

// Root patch: clone incumbent bootstrap and make only the explicitly bounded
// static URI changes. A candidate root is never adopted wholesale. Guide
// registrations are merged only as identifiable literal tuples in array
// expressions; if their structure cannot be matched, preparation stops.
function walk(node, fn, parent = null, property = '') {
  if (!node || typeof node !== 'object') return;
  fn(node, parent, property);
  for (const [key, value] of Object.entries(node)) {
    if (['start', 'end', 'range', 'loc', 'raw'].includes(key)) continue;
    if (Array.isArray(value)) value.forEach(item => walk(item, fn, node, key)); else if (value && typeof value === 'object') walk(value, fn, node, key);
  }
}
const routeMap = new Map([
  ['/staff/inquiries', '/communications/messages'],
  ['/communications/policies', '/communications/policies/public'],
  ['/knowledge', '/communications/faqs'],
]);
const oldRootText = fs.readFileSync(path.join(incumbent, rootOld.file), 'utf8');
const candidateRootText = fs.readFileSync(path.join(candidate, rootNew.file), 'utf8');
const oldRootAst = parse(oldRootText);
const nextRootAst = parse(candidateRootText);
const rootEdits = [];
function rewriteRootNodeIdentifiers(module, node, replacements) {
  const { variableByIdentifier } = moduleVariableMap(module);
  const edits = [];
  walk(node, (current, parent) => {
    if (current.type !== 'Identifier') return;
    const replacement = replacements.get(variableByIdentifier.get(current));
    if (!replacement || current.name === replacement) return;
    if (parent?.type === 'Property' && parent.shorthand) throw new Error(`Cannot safely graft shorthand app-root binding ${current.name}.`);
    edits.push({ start: current.start, end: current.end, text: replacement });
  });
  let output = module.text.slice(node.start, node.end);
  for (const edit of edits.sort((a, b) => b.start - a.start)) {
    output = output.slice(0, edit.start - node.start) + edit.text + output.slice(edit.end - node.start);
  }
  return output;
}
function uniqueRootIdentifier(module, base) {
  let name = base;
  let suffix = 2;
  while (module.moduleScope.set.has(name)) name = `${base}${suffix++}`;
  return name;
}
function nodeContains(node, target) {
  let found = false;
  walk(node, current => { if (current === target) found = true; });
  return found;
}
function rootExpressionShape(module, node) {
  const { variableByIdentifier } = moduleVariableMap(module);
  const localIds = new Map();
  const normalize = (current, parent = null, property = '') => {
    if (current === null || typeof current !== 'object') return current;
    if (Array.isArray(current)) return current.map(item => normalize(item, parent, property));
    if (current.type === 'Identifier') {
      if ((parent?.type === 'MemberExpression' && property === 'property' && !parent.computed) ||
          (parent?.type === 'Property' && property === 'key' && !parent.computed) ||
          (parent?.type === 'MethodDefinition' && property === 'key' && !parent.computed)) return { type: 'Identifier', name: current.name };
      const variable = variableByIdentifier.get(current);
      if (variable?.scope?.type === 'module') return { type: 'Identifier', name: `MODULE:${variable.name}` };
      if (variable && !localIds.has(variable)) localIds.set(variable, `LOCAL:${localIds.size}`);
      return { type: 'Identifier', name: localIds.get(variable) ?? current.name };
    }
    const output = {};
    for (const [key, value] of Object.entries(current)) {
      if (['start', 'end', 'range', 'loc', 'raw', 'parent'].includes(key)) continue;
      output[key] = normalize(value, current, key);
    }
    return output;
  };
  return JSON.stringify(normalize(node));
}
function applicationRootWithGuideCalls(module, resolverVariable, coverageVariable) {
  const { variableByIdentifier } = moduleVariableMap(module);
  const candidates = [];
  for (const node of module.ast.body) {
    if (node.type !== 'FunctionDeclaration') continue;
    const calls = new Map([[resolverVariable, []], [coverageVariable, []]]);
    walk(node, current => {
      if (current.type !== 'CallExpression' || current.callee.type !== 'Identifier') return;
      const variable = variableByIdentifier.get(current.callee);
      if (calls.has(variable)) calls.get(variable).push(current);
    });
    if (calls.get(resolverVariable).length === 1 && calls.get(coverageVariable).length === 1) candidates.push({ node, resolverCall: calls.get(resolverVariable)[0], coverageCall: calls.get(coverageVariable)[0] });
  }
  if (candidates.length !== 1) throw new Error(`ApplicationRoot resolver/coverage call-site pair is ${candidates.length ? 'ambiguous' : 'missing'}.`);
  return candidates[0];
}
function applicationProgressCalls(module, applicationNode) {
  const { variableByIdentifier } = moduleVariableMap(module);
  const helpers = [];
  walk(applicationNode, node => {
    if (node.type !== 'FunctionDeclaration' || node === applicationNode) return;
    let pagePrefix = false;
    walk(node, current => {
      if (current.type === 'TemplateLiteral' && current.quasis.length === 2 &&
          (current.quasis[0].value?.cooked ?? current.quasis[0].value?.raw) === 'page:' && current.expressions.length === 1) pagePrefix = true;
    });
    if (pagePrefix && node.id) {
      const variable = variableByIdentifier.get(node.id);
      if (variable) helpers.push(variable);
    }
  });
  if (helpers.length !== 1) throw new Error(`ApplicationRoot page-progress-key helper is ${helpers.length ? 'ambiguous' : 'missing'}.`);
  const calls = [];
  walk(applicationNode, node => {
    if (node.type === 'CallExpression' && node.callee.type === 'Identifier' && variableByIdentifier.get(node.callee) === helpers[0]) calls.push(node);
  });
  if (calls.length !== 3) throw new Error(`ApplicationRoot uses page-progress-key helper ${calls.length} times; expected exactly three.`);
  return calls;
}
function applyCommunicationsRootGuidePatch(plan, rootEdits, oldRootText) {
  if (!plan) return null;
  const candidateRoot = plan.candidateRoot;
  const incumbentRoot = plan.incumbentRoot;
  const { variableByIdentifier: incumbentVariables } = moduleVariableMap(incumbentRoot);
  const newWorkspaceHelperName = uniqueRootIdentifier(incumbentRoot, '__nexiamCommunicationsWorkspaceScope');
  const newGuideBuilderName = uniqueRootIdentifier(incumbentRoot, '__nexiamCommunicationsGuideBuilder');
  const newWorkspaceResolverName = uniqueRootIdentifier(incumbentRoot, '__nexiamCommunicationsWorkspaceResolver');
  const candidateSy = plan.workspaceVariable;
  const candidateAo = plan.guideBuilderVariable;
  if (!candidateSy || !candidateAo) throw new Error('Candidate communications guide leaf helper bindings changed.');
  const leafFunctions = [
    { variable: candidateSy, node: functionDefinitionForVariable(candidateSy), name: newWorkspaceHelperName },
    { variable: candidateAo, node: functionDefinitionForVariable(candidateAo), name: newGuideBuilderName },
    { variable: plan.communicationsResolverVariable, node: plan.communicationsResolver, name: newWorkspaceResolverName },
  ];
  if (leafFunctions.some(item => !item.node)) throw new Error('Candidate communications guide helper function definitions changed.');
  const coverageMap = new Map([
    [candidateRoot.moduleScope.set.get(plan.candidateCoverageFunction.id.name), plan.incumbentCoverageFunction.id.name],
    [plan.candidateCoverageList, plan.incumbentCoverageList.name],
    [candidateSy, newWorkspaceHelperName],
  ]);
  if ([...coverageMap.keys()].some(variable => !variable)) throw new Error('Candidate page-guide coverage captures are incomplete.');
  const graftedCoverage = rewriteRootNodeIdentifiers(candidateRoot, plan.candidateCoverageFunction, coverageMap);
  const leafFunctionsText = leafFunctions.map(item => rewriteRootNodeIdentifiers(candidateRoot, item.node, new Map([
    [item.variable, item.name],
    [candidateSy, newWorkspaceHelperName],
    [candidateAo, newGuideBuilderName],
  ])));
  if (new Set(leafFunctionsText).size !== leafFunctionsText.length) throw new Error('Candidate communications root helper output is not unique.');
  const resolverFunction = plan.incumbentResolverFunction;
  const resolverParameters = resolverFunction.params;
  if (resolverParameters.length !== 3 || resolverParameters.some(parameter => parameter.type !== 'Identifier')) throw new Error('Incumbent page-guide resolver parameters are unsupported.');
  const oldCoverageCalls = [];
  walk(resolverFunction, node => {
    if (node.type === 'CallExpression' && node.callee.type === 'Identifier' && incumbentVariables.get(node.callee) === plan.incumbentCoverageVariable) oldCoverageCalls.push(node);
  });
  if (oldCoverageCalls.length !== 1 || oldCoverageCalls[0].arguments.length !== 1) throw new Error('Incumbent page-guide resolver coverage guard has changed.');
  const guardCall = oldCoverageCalls[0];
  const guardStatement = resolverFunction.body.body.find(statement => statement.type === 'IfStatement' && nodeContains(statement.test, guardCall));
  if (!guardStatement || guardStatement.consequent.type !== 'ReturnStatement') throw new Error('Incumbent page-guide resolver coverage guard is not a fail-closed early return.');
  const guardArgument = guardCall.arguments[0];
  if (guardArgument.type !== 'Identifier' || incumbentVariables.get(guardArgument) !== incumbentVariables.get(resolverParameters[0])) throw new Error('Incumbent page-guide resolver coverage guard is not keyed by its component parameter.');
  const resolverParameterNames = resolverParameters.map(parameter => parameter.name);
  rootEdits.push({ start: guardCall.start, end: guardCall.end, text: `${guardCall.callee.name}(${resolverParameterNames[0]},${resolverParameterNames[1]})` });
  const resolverScope = incumbentRoot.manager.scopes.find(scope => scope.block === resolverFunction);
  if (!resolverScope) throw new Error('Incumbent page-guide resolver lexical scope is unavailable.');
  let temporary = uniqueRootIdentifier(incumbentRoot, '__nexiamCommunicationsGuide');
  while (resolverScope.set.has(temporary)) temporary = `${temporary}Next`;
  rootEdits.push({
    start: guardStatement.end,
    end: guardStatement.end,
    text: `const ${temporary}=${newWorkspaceResolverName}(${resolverParameterNames.join(',')});if(${temporary})return ${temporary};`,
  });
  const appCalls = applicationRootWithGuideCalls(candidateRoot, plan.candidateResolverVariable, plan.candidateCoverageVariable);
  const oldAppCalls = applicationRootWithGuideCalls(incumbentRoot, plan.incumbentResolverVariable, plan.incumbentCoverageVariable);
  const candidateComponent = appCalls.resolverCall.arguments[0];
  const candidateUrl = appCalls.resolverCall.arguments[1];
  const oldComponent = oldAppCalls.resolverCall.arguments[0];
  const oldUrl = oldAppCalls.resolverCall.arguments[1];
  if (!candidateComponent || !candidateUrl || !oldComponent || !oldUrl ||
      rootExpressionShape(candidateRoot, candidateComponent) !== rootExpressionShape(candidateRoot, appCalls.coverageCall.arguments[0]) ||
      rootExpressionShape(candidateRoot, candidateUrl) !== rootExpressionShape(candidateRoot, appCalls.coverageCall.arguments[1]) ||
      rootExpressionShape(incumbentRoot, oldComponent) !== rootExpressionShape(incumbentRoot, oldAppCalls.coverageCall.arguments[0]) ||
      rootExpressionShape(candidateRoot, candidateComponent) !== rootExpressionShape(incumbentRoot, oldComponent) ||
      rootExpressionShape(candidateRoot, candidateUrl) !== rootExpressionShape(incumbentRoot, oldUrl)) {
    throw new Error('ApplicationRoot resolver and coverage call arguments do not have the same component/URL ABI.');
  }
  rootEdits.push({
    start: oldAppCalls.coverageCall.start,
    end: oldAppCalls.coverageCall.end,
    text: `${oldAppCalls.coverageCall.callee.name}(${oldRootText.slice(oldComponent.start, oldComponent.end)},${oldRootText.slice(oldUrl.start, oldUrl.end)})`,
  });
  const candidateProgressCalls = applicationProgressCalls(candidateRoot, appCalls.node);
  const oldProgressCalls = applicationProgressCalls(incumbentRoot, oldAppCalls.node);
  const candidateProgressMembers = [];
  walk(appCalls.node, (node, parent) => {
    if (node.type === 'MemberExpression' && !node.computed && node.property.name === 'progressKey' && parent?.type === 'LogicalExpression' && parent.operator === '??') candidateProgressMembers.push({ member: node, fallback: parent.right });
  });
  if (candidateProgressMembers.length !== 3 || oldProgressCalls.length !== candidateProgressCalls.length) throw new Error('ApplicationRoot walkthrough progressKey expression shape changed.');
  const candidateParentMap = new WeakMap();
  walk(appCalls.node, (node, parent) => { if (parent) candidateParentMap.set(node, parent); });
  const progressEvidence = [];
  for (let index = 0; index < candidateProgressCalls.length; index += 1) {
    const candidateCall = candidateProgressCalls[index];
    const oldCall = oldProgressCalls[index];
    const candidateMember = candidateProgressMembers.find(item => item.fallback === candidateCall)?.member;
    const candidateLogical = candidateMember && candidateParentMap.get(candidateMember);
    if (!candidateMember || candidateLogical?.type !== 'LogicalExpression' || candidateLogical.operator !== '??' || candidateLogical.right !== candidateCall ||
        rootExpressionShape(candidateRoot, candidateCall.arguments[0]) !== rootExpressionShape(incumbentRoot, oldCall.arguments[0])) {
      throw new Error(`ApplicationRoot walkthrough progressKey fallback ${index + 1} has an unsupported shape.`);
    }
    const candidateCoverageObject = candidateCall.arguments[0]?.type === 'LogicalExpression' && candidateCall.arguments[0].left?.type === 'MemberExpression'
      ? candidateCall.arguments[0].left.object
      : null;
    const oldCoverageObject = oldCall.arguments[0]?.type === 'LogicalExpression' && oldCall.arguments[0].left?.type === 'MemberExpression'
      ? oldCall.arguments[0].left.object
      : null;
    if (!candidateCoverageObject || !oldCoverageObject ||
        rootExpressionShape(candidateRoot, candidateMember.object) !== rootExpressionShape(candidateRoot, candidateCoverageObject) ||
        rootExpressionShape(incumbentRoot, oldCoverageObject) !== rootExpressionShape(candidateRoot, candidateCoverageObject)) {
      throw new Error(`ApplicationRoot walkthrough progressKey fallback ${index + 1} does not use the same URL-scoped coverage object.`);
    }
    const progressFallback = `(${oldRootText.slice(oldCoverageObject.start, oldCoverageObject.end)}?.progressKey??${oldRootText.slice(oldCall.start, oldCall.end)})`;
    rootEdits.push({ start: oldCall.start, end: oldCall.end, text: progressFallback });
    progressEvidence.push({
      incumbentSha256: sha(oldRootText.slice(oldCall.start, oldCall.end)),
      candidateSha256: sha(candidateRoot.text.slice(candidateCall.start, candidateCall.end)),
      releaseSha256: sha(progressFallback),
    });
  }
  const graftedOutput = `\n${leafFunctionsText.join('\n')}\n${graftedCoverage}\nexport{${resolverFunction.id.name} as ${plan.resolverReleaseAlias}};\n`;
  rootEdits.push({ start: oldRootText.length, end: oldRootText.length, text: graftedOutput });
  return {
    candidateResolverFunctionSha256: sha(directRootFunctionFingerprint(candidateRoot, plan.candidateResolverAlias)),
    candidateCoverageFunctionSha256: sha(directRootFunctionFingerprint(candidateRoot, plan.candidateCoverageAlias)),
    incumbentCoverageFunctionSha256: sha(directRootFunctionFingerprint(incumbentRoot, plan.incumbentCoverageAlias)),
    graftedWorkspaceResolverSha256: sha(leafFunctionsText[2]),
    graftedCoverageSha256: sha(graftedCoverage),
    releaseExport: plan.resolverReleaseAlias,
    incumbentResolver: resolverFunction.id.name,
    workspaceHelper: newWorkspaceHelperName,
    guideBuilder: newGuideBuilderName,
    workspaceResolver: newWorkspaceResolverName,
    progressKeyFallbacks: progressEvidence,
    candidateRootAliasClosureHashes: plan.candidateRootAliasClosureHashes,
    incumbentRootAliasClosureHash: plan.incumbentRootAliasClosureHash,
  };
}
const routeRewriteEvidence = [];
const communicationsRootGuideEvidence = applyCommunicationsRootGuidePatch(communicationsRootGuidePlan, rootEdits, oldRootText);
walk(oldRootAst, node => {
  if (node.type !== 'Literal' || typeof node.value !== 'string') return;
  const replacement = routeMap.get(node.value);
  if (replacement) {
    rootEdits.push({ start: node.start, end: node.end, text: JSON.stringify(replacement) });
    routeRewriteEvidence.push({ from: node.value, to: replacement });
  }
});
const rootLoaderKeys = [...new Set([...targets, ...routeOnlyTargets, ...newTargets])];
const pageGlobKey = key => `./${key.replace(/^resources\/js\//, '')}`;
function rootLoaderRegistry(ast, keys, description) {
  const candidates = [];
  walk(ast, node => {
    if (node.type !== 'ObjectExpression') return;
    const properties = new Map();
    for (const property of node.properties) {
      if (property.type !== 'Property' || property.computed || property.key.type !== 'Literal' || typeof property.key.value !== 'string') continue;
      const matches = keys.filter(key => pageGlobKey(key) === property.key.value);
      for (const key of matches) {
        if (properties.has(key)) throw new Error(`${description} glob registry duplicates ${key}`);
        properties.set(key, property);
      }
    }
    if (keys.every(key => properties.has(key))) candidates.push({ node, properties });
  });
  if (candidates.length !== 1) throw new Error(`${description} page-loader registry is ${candidates.length ? 'ambiguous' : 'missing'} for the explicit communications page set.`);
  return candidates[0];
}
function loaderImportSources(property) {
  const sources = [];
  walk(property.value, node => {
    if (node.type === 'ImportExpression' && node.source?.type === 'Literal' && typeof node.source.value === 'string') sources.push(node.source.value);
  });
  return sources;
}
const existingRootLoaderKeys = [...new Set([...targets, ...routeOnlyTargets])];
const oldLoaderRegistry = rootLoaderRegistry(oldRootAst, existingRootLoaderKeys, 'Incumbent root');
const candidateLoaderRegistry = rootLoaderRegistry(nextRootAst, rootLoaderKeys, 'Candidate root');
const rootLoaderEvidence = [];
for (const key of existingRootLoaderKeys) {
  const oldProperty = oldLoaderRegistry.properties.get(key);
  const candidateProperty = candidateLoaderRegistry.properties.get(key);
  const candidateFile = nextManifest[key].file;
  const oldFile = oldManifest[key].file;
  if (!loaderImportSources(oldProperty).includes(`./${path.basename(oldFile)}`)) throw new Error(`Incumbent root loader for ${key} does not point to its manifest module.`);
  if (!loaderImportSources(candidateProperty).includes(`./${path.basename(candidateFile)}`)) throw new Error(`Candidate root loader for ${key} does not point to its manifest module.`);
  const releaseFile = newTargets.includes(key) ? newFileByKey.get(key) : stagedByKey.get(key) ?? versionedOld.get(oldFile);
  if (!releaseFile) throw new Error(`No staged module path is available to root loader for ${key}.`);
  const loaderText = `()=>import(${JSON.stringify(`./${path.basename(releaseFile)}`)})`;
  rootEdits.push({ start: oldProperty.value.start, end: oldProperty.value.end, text: loaderText });
  rootLoaderEvidence.push({
    pageKey: key,
    incumbentFile: oldFile,
    incumbentLoaderSha256: sha(oldRootText.slice(oldProperty.value.start, oldProperty.value.end)),
    candidateFile,
    candidateLoaderSha256: sha(candidateRootText.slice(candidateProperty.value.start, candidateProperty.value.end)),
    releaseFile,
    releaseLoaderSha256: sha(loaderText),
    mode: routeOnlyTargets.includes(key) ? 'incumbent-route-only' : 'owned-page',
  });
}
const newLoaderProperties = [];
for (const key of newTargets) {
  const candidateProperty = candidateLoaderRegistry.properties.get(key);
  const candidateFile = nextManifest[key].file;
  if (!loaderImportSources(candidateProperty).includes(`./${path.basename(candidateFile)}`)) throw new Error(`Candidate root loader for new owned page ${key} does not point to its manifest module.`);
  const releaseFile = newFileByKey.get(key);
  const loaderText = `()=>import(${JSON.stringify(`./${path.basename(releaseFile)}`)})`;
  newLoaderProperties.push(`${JSON.stringify(pageGlobKey(key))}:${loaderText}`);
  rootLoaderEvidence.push({
    pageKey: key,
    incumbentFile: null,
    incumbentLoaderSha256: null,
    candidateFile,
    candidateLoaderSha256: sha(candidateRootText.slice(candidateProperty.value.start, candidateProperty.value.end)),
    releaseFile,
    releaseLoaderSha256: sha(loaderText),
    mode: 'new-owned-page',
  });
}
if (newLoaderProperties.length) {
  const lastProperty = oldLoaderRegistry.node.properties.at(-1);
  if (!lastProperty) throw new Error('Incumbent page-loader registry has no stable insertion point.');
  const beforeClose = oldRootText.slice(lastProperty.end, oldLoaderRegistry.node.end - 1);
  const separator = beforeClose.includes(',') ? '' : ',';
  rootEdits.push({ start: oldLoaderRegistry.node.end - 1, end: oldLoaderRegistry.node.end - 1, text: `${separator}${newLoaderProperties.join(',')}` });
}
// Copy exact guide tuple nodes for owned component keys, identified by the
// component's source path appearing as a static string in the tuple. The
// incumbent root must have one corresponding guide array and candidate must
// provide each selected tuple; otherwise retaining unrelated root semantics
// cannot be proven and staging fails closed.
function guideTuples(ast) {
  const result = new Map();
  walk(ast, node => {
    if (node.type !== 'ArrayExpression' || !node.elements.length) return;
    for (const element of node.elements) {
      if (element?.type !== 'ArrayExpression') continue;
      const first = element.elements[0];
      if (first?.type !== 'Literal' || typeof first.value !== 'string') continue;
      for (const key of guideKeys) {
        const component = key.replace(/^resources\/js\/Pages\//, '').replace(/\.svelte$/, '');
        if (first.value !== component) continue;
        if (result.has(key)) throw new Error(`Multiple root guide tuples identify ${component}.`);
        result.set(key, { node: element, array: node, component });
      }
    }
  });
  return result;
}
const oldGuides = guideTuples(oldRootAst);
const nextGuides = guideTuples(nextRootAst);
const selectedGuideRanges = guideKeys.filter(key => targets.includes(key) || ownedPairs.has(key)).map(key => oldGuides.get(key)?.node).filter(Boolean);
for (let index = rootEdits.length - 1; index >= 0; index -= 1) {
  if (selectedGuideRanges.some(node => rootEdits[index].start >= node.start && rootEdits[index].end <= node.end)) rootEdits.splice(index, 1);
}
for (const key of guideKeys) {
  if (!targets.includes(key) && !ownedPairs.has(key)) continue;
  const oldTuple = oldGuides.get(key);
  const nextTuple = nextGuides.get(key);
  if (!oldTuple || !nextTuple || oldTuple.component !== nextTuple.component) throw new Error(`Cannot prove exact root guide tuple migration for ${key}`);
  // Root guide tuple patch is intentionally limited to its own range. We
  // replace the old tuple only; all unrelated root statements and tuples stay.
  rootEdits.push({ start: oldTuple.node.start, end: oldTuple.node.end, text: candidateRootText.slice(nextTuple.node.start, nextTuple.node.end) });
}
let rootText = oldRootText;
for (const edit of rootEdits.sort((a, b) => b.start - a.start)) rootText = rootText.slice(0, edit.start) + edit.text + rootText.slice(edit.end);
const rootFile = `assets/${path.basename(fileSuffix(rootOld.file))}`;
const copied = new Map();
function rewriteIncumbentReferences(text) {
  const ast = parse(text);
  const edits = [];
  walk(ast, node => {
    if (node.type !== 'Literal' || typeof node.value !== 'string') return;
    let target = node.value;
    if (target.startsWith('assets/')) target = versionedOld.get(target) ?? target;
    else if (target.startsWith('./')) {
      const next = versionedOld.get(`assets/${target.slice(2)}`);
      if (next) target = `./${path.basename(next)}`;
    }
    if (target !== node.value) edits.push({ start: node.start, end: node.end, text: JSON.stringify(target) });
  });
  let output = text;
  for (const edit of edits.sort((a, b) => b.start - a.start)) output = output.slice(0, edit.start) + edit.text + output.slice(edit.end);
  return output;
}
rootText = rewriteIncumbentReferences(rootText);
const rootPatchEvidence = {
  baselineRoot: rootOld.file,
  baselineRootSha256: sha(oldRootText),
  candidateRoot: rootNew.file,
  candidateRootSha256: sha(candidateRootText),
  releaseRoot: rootFile,
  releaseRootSha256: sha(rootText),
  communicationsGuideRuntime: communicationsRootGuideEvidence,
  pageLoaderMappings: rootLoaderEvidence,
  rootRuntimeExportMappings: rootAliasEvidence,
  guideTupleMappings: guideKeys.filter(key => targets.includes(key) || ownedPairs.has(key)).map(key => ({
    component: key,
    incumbentTupleSha256: sha(oldRootText.slice(oldGuides.get(key).node.start, oldGuides.get(key).node.end)),
    candidateTupleSha256: sha(candidateRootText.slice(nextGuides.get(key).node.start, nextGuides.get(key).node.end)),
  })),
};
const routeOnlyOldFiles = new Set(routeOnlyTargets.map(key => oldManifest[key].file));
const targetedOld = new Set([...ownedPairs.values()].map(value => value.old.entry.file));
for (const file of routeOnlyOldFiles) targetedOld.add(file);
for (const [oldFile, outputFile] of versionedOld) {
  if (oldFile === rootOld.file || targetedOld.has(oldFile)) continue;
  const source = path.join(incumbent, oldFile);
  if (!fs.existsSync(source)) throw new Error(`Incumbent JS asset missing: ${oldFile}`);
  copied.set(outputFile, Buffer.from(rewriteIncumbentReferences(fs.readFileSync(source, 'utf8'))));
}
copied.set(rootFile, Buffer.from(rootText));
for (const [key, text] of routeOnlyTransformed) {
  const outputFile = versionedOld.get(oldManifest[key].file);
  if (!outputFile) throw new Error(`No versioned output path for route-only target ${key}`);
  const output = Buffer.from(rewriteIncumbentReferences(text));
  copied.set(outputFile, output);
  routeOnlyEvidence[key].releaseFile = outputFile;
  routeOnlyEvidence[key].finalReleaseSha256 = sha(output);
}
for (const [key, output] of transformed) {
  const outputPath = key === rootKey ? rootFile : newSelectedKeys.includes(key) ? newFileByKey.get(key) : stagedByKey.get(key);
  if (!outputPath) throw new Error(`No output path for owned module ${key}`);
  copied.set(outputPath, Buffer.from(output.text));
}
for (const [key, result] of Object.entries(routeOnlyEvidence)) {
  rootPatchEvidence.routeOnlyMappings ??= {};
  rootPatchEvidence.routeOnlyMappings[key] = result;
}
const manifest = structuredClone(oldManifest);
for (const entry of Object.values(manifest)) if (entry.file?.endsWith('.js')) entry.file = versionedOld.get(entry.file);
manifest[rootKey].file = rootFile;
manifest[rootKey].dynamicImports = [...new Set([...(manifest[rootKey].dynamicImports ?? []), ...newTargets])];
for (const [key, output] of transformed) {
  if (newSelectedKeys.includes(key)) {
    manifest[key] = structuredClone(nextManifest[key]);
    manifest[key].file = newFileByKey.get(key);
    manifest[key].imports = output.imports;
  } else if (key !== rootKey) {
    const incumbentKey = ownedPairs.get(key)?.old.key;
    if (!incumbentKey || !manifest[incumbentKey]) throw new Error(`No incumbent manifest owner for selected component ${key}`);
    manifest[incumbentKey].file = stagedByKey.get(key);
    manifest[incumbentKey].imports = output.imports;
  }
}
for (const key of [...targets, ...ownedPairs.keys()]) {
  if (!ownedPairs.has(key)) continue;
  const oldEntry = oldManifest[ownedPairs.get(key).old.key];
  const nextEntry = nextManifest[key];
  if (JSON.stringify(nextEntry.assets ?? []) !== JSON.stringify(oldEntry.assets ?? [])) throw new Error(`Owned existing component changed static asset closure: ${key}`);
}

// Pair emitted CSS by each manifest owner's ordered CSS slots. Hashed names
// are expected to differ between builds; ownership is the stable slot, not
// the emitted filename.
const styleOwners = [...new Set([...ownedPairs.keys(), ...newSelectedKeys, rootKey])];
const candidateCssToBaseline = new Map();
const preservedIncumbentRootCssSlots = {};
for (const key of styleOwners) {
  const nextEntry = nextManifest[key];
  const oldEntry = key === rootKey ? oldManifest[rootKey] : ownedPairs.get(key)?.old.entry ?? null;
  const nextCss = nextEntry?.css ?? [];
  const oldCss = oldEntry?.css ?? [];
  const preservesIncumbentRootCssExtras = key === rootKey && nextCss.length === 1 && oldCss.length > nextCss.length;
  if (oldEntry && nextCss.length !== oldCss.length && !preservesIncumbentRootCssExtras) throw new Error(`CSS slot count changed for owned manifest owner ${key}; cannot pair candidate stylesheets safely.`);
  if (preservesIncumbentRootCssExtras) {
    preservedIncumbentRootCssSlots[key] = oldCss.slice(nextCss.length).map((file, index) => ({
      slot: nextCss.length + index,
      file,
      sha256: sha(fs.readFileSync(path.join(incumbent, file))),
    }));
  }
  nextCss.forEach((candidateFile, index) => {
    if (!oldEntry && candidateCssToBaseline.has(candidateFile)) return;
    const incumbentFile = oldEntry ? oldCss[index] : null;
    if (candidateCssToBaseline.has(candidateFile) && candidateCssToBaseline.get(candidateFile) !== incumbentFile) throw new Error(`Candidate stylesheet ${candidateFile} maps to multiple incumbent CSS slots.`);
    candidateCssToBaseline.set(candidateFile, incumbentFile);
  });
}

const ownedClasses = new Set();
let classValueMap = new Map();
let hasUnboundedClassExpression = false;
function expressionStrings(expression) {
  if (!expression || typeof expression !== 'object') return { values: new Set(), unknown: true };
  if (expression.type === 'Identifier' && classValueMap.has(expression.name)) return classValueMap.get(expression.name);
  if (expression.type === 'MemberExpression') {
    const property = expression.computed ? expression.property?.value : expression.property?.name;
    if (typeof property === 'string' && classValueMap.has(property)) return classValueMap.get(property);
  }
  if ((expression.type === 'Literal' || expression.type === 'StringLiteral') && typeof expression.value === 'string') return { values: new Set([expression.value]), unknown: false };
  if (expression.type === 'TemplateLiteral') {
    let values = new Set(['']);
    let unknown = false;
    for (let index = 0; index < expression.quasis.length; index += 1) {
      const quasi = expression.quasis[index].value?.cooked ?? expression.quasis[index].value?.raw ?? '';
      values = new Set([...values].map(value => value + quasi));
      if (index < expression.expressions.length) {
        const branch = expressionStrings(expression.expressions[index]);
        if (branch.unknown) return { values: new Set(), unknown: true };
        if (branch.values.size) values = new Set([...values].flatMap(value => [...branch.values].map(item => value + item)));
        else values = new Set();
      }
      if (values.size > 128) return { values: new Set(), unknown: true };
    }
    return { values, unknown };
  }
  if (expression.type === 'ConditionalExpression') {
    const yes = expressionStrings(expression.consequent);
    const no = expressionStrings(expression.alternate);
    return { values: new Set([...yes.values, ...no.values]), unknown: yes.unknown || no.unknown };
  }
  if (expression.type === 'BinaryExpression' && expression.operator === '+') {
    const left = expressionStrings(expression.left);
    const right = expressionStrings(expression.right);
    if (left.values.size * right.values.size > 128) return { values: new Set(), unknown: true };
    return { values: new Set([...left.values].flatMap(a => [...right.values].map(b => a + b))), unknown: left.unknown || right.unknown };
  }
  const strings = new Set();
  const visit = node => {
    if (!node || typeof node !== 'object') return;
    if ((node.type === 'Literal' || node.type === 'StringLiteral') && typeof node.value === 'string') strings.add(node.value);
    if (node.type === 'TemplateLiteral') for (const quasi of node.quasis) {
      const value = quasi.value?.cooked ?? quasi.value?.raw;
      if (value) strings.add(value);
    }
    for (const [key, value] of Object.entries(node)) {
      if (['start', 'end', 'loc', 'range', 'parent'].includes(key)) continue;
      if (Array.isArray(value)) value.forEach(visit); else if (value && typeof value === 'object') visit(value);
    }
  };
  visit(expression);
  return { values: strings, unknown: true };
}
function addClassText(value) {
  for (const name of String(value).split(/\s+/).filter(Boolean)) ownedClasses.add(name);
}
function collectClassDefinitions(ast) {
  const visit = node => {
    if (!node || typeof node !== 'object') return;
    if (node.type === 'Property') {
      const name = node.key?.name ?? node.key?.value;
      if (typeof name === 'string' && /class(?:Name|Names|List|es)?$/i.test(name)) {
        const result = expressionStrings(node.value);
        const entry = classValueMap.get(name) ?? { values: new Set(), unknown: false };
        result.values.forEach(value => entry.values.add(value));
        entry.unknown ||= result.unknown;
        classValueMap.set(name, entry);
        result.values.forEach(addClassText);
      }
    }
    if (node.type === 'VariableDeclarator' && node.id?.type === 'Identifier' && /class(?:Name|Names|List|es)?$/i.test(node.id.name)) {
      const result = expressionStrings(node.init);
      classValueMap.set(node.id.name, result);
      result.values.forEach(addClassText);
    }
    for (const [property, value] of Object.entries(node)) {
      if (['start', 'end', 'loc', 'parent'].includes(property)) continue;
      if (Array.isArray(value)) value.forEach(visit); else if (value && typeof value === 'object') visit(value);
    }
  };
  visit(ast);
}
for (const key of [...ownedPairs.keys(), ...newSelectedKeys]) {
  const sourcePath = nextManifest[key]?.src ?? newComponentByKey.get(key)?.sourcePath;
  if (!sourcePath?.endsWith('.svelte')) continue;
  const absolute = path.resolve(process.env.SOURCE_ROOT ?? '.', sourcePath);
  const source = fs.readFileSync(absolute, 'utf8');
  const ast = svelteParse(source, { filename: absolute });
  classValueMap = new Map();
  collectClassDefinitions(ast);
  const visit = node => {
    if (!node || typeof node !== 'object') return;
    if (node.type === 'ClassDirective') addClassText(node.name);
    if (node.type === 'Attribute' && node.name === 'class' && Array.isArray(node.value)) {
      for (const part of node.value) {
        if (part?.type === 'Text') addClassText(part.data);
        else if (part?.expression) {
          const result = expressionStrings(part.expression);
          result.values.forEach(addClassText);
          hasUnboundedClassExpression ||= result.unknown;
        }
      }
    }
    for (const [property, value] of Object.entries(node)) {
      if (['start', 'end', 'loc', 'parent'].includes(property)) continue;
      if (Array.isArray(value)) value.forEach(visit); else if (value && typeof value === 'object') visit(value);
    }
  };
  visit(ast.fragment);
}

const baselineCssSelectors = new Set();
const baselineCustomProperties = new Set();
for (const file of new Set(Object.values(oldManifest).flatMap(entry => entry.css ?? []))) {
  const root = postcss.parse(fs.readFileSync(path.join(incumbent, file), 'utf8'), { from: file });
  root.walkRules(rule => selectorParser(selectors => selectors.each(selector => baselineCssSelectors.add(cssSelectorIdentity(rule, selector.toString())))).processSync(rule.selector));
  root.walkDecls(declaration => { if (declaration.prop.startsWith('--')) baselineCustomProperties.add(declaration.prop); });
}
const cssOutputs = [];
const adoptedSelectors = new Set();
function tokenizeCssValue(value) {
  const tokenizer = postcssTokenizer(new postcss.Input(value));
  const tokens = [];
  for (let token = tokenizer.nextToken(); token; token = tokenizer.nextToken()) tokens.push(token);
  return tokens;
}
function findFunctionClose(tokens, openingIndex) {
  let depth = 1;
  for (let index = openingIndex + 1; index < tokens.length; index += 1) {
    if (tokens[index][0] === '(') depth += 1;
    else if (tokens[index][0] === ')') {
      depth -= 1;
      if (depth === 0) return index;
    }
  }
  throw new Error('Unclosed CSS function in owned stylesheet declaration.');
}
function parseStaticCssUrl(raw, candidateCssFile) {
  const tokens = tokenizeCssValue(raw).filter(token => token[0] !== 'space');
  if (tokens.some(token => token[0] === 'comment')) throw new Error(`CSS URL comments are not supported in owned rules (${candidateCssFile}).`);
  if (tokens.length !== 1 || !['word', 'string'].includes(tokens[0][0])) throw new Error(`CSS URL is not a single static token in ${candidateCssFile}.`);
  const token = tokens[0];
  if (token[1].includes('\\')) throw new Error(`Escaped CSS URL is not statically bounded in ${candidateCssFile}.`);
  const rawUrl = token[0] === 'string' ? token[1].slice(1, -1) : token[1];
  if (rawUrl.includes('(') || rawUrl.includes(')')) throw new Error(`Nested CSS URL function is unsupported in ${candidateCssFile}.`);
  return rawUrl;
}
function assertCssVariableUse(raw, candidateCssFile, localProperties) {
  const tokens = tokenizeCssValue(raw);
  let depth = 0;
  let head = '';
  let hasFallback = false;
  for (const token of tokens) {
    if (token[0] === '(') depth += 1;
    else if (token[0] === ')') depth -= 1;
    if (depth === 0 && token[0] === 'comment') continue;
    const value = token[1];
    const comma = depth === 0 ? value.indexOf(',') : -1;
    if (comma >= 0) {
      head += value.slice(0, comma);
      hasFallback = true;
      break;
    }
    head += value;
  }
  const variable = head.trim();
  if (!/^--[A-Za-z0-9_-]+$/.test(variable)) throw new Error(`CSS var() name is not statically provable in ${candidateCssFile}.`);
  if (!baselineCustomProperties.has(variable) && !localProperties.has(variable) && !hasFallback) throw new Error(`Owned CSS rule references undefined custom property ${variable} in ${candidateCssFile}.`);
}
function collectRuleUrls(rule, candidateCssFile) {
  const localProperties = new Set();
  rule.walkDecls(declaration => { if (declaration.prop.startsWith('--')) localProperties.add(declaration.prop); });
  rule.walkDecls(declaration => {
    const tokens = tokenizeCssValue(declaration.value);
    for (let index = 0; index < tokens.length; index += 1) {
      const token = tokens[index];
      if (token[0] !== 'word') continue;
      if (token[1].includes('\\')) throw new Error(`Escaped CSS function/value is not statically bounded in ${candidateCssFile}.`);
      const name = token[1].toLowerCase();
      if (name !== 'url' && name !== 'var') continue;
      const next = tokens[index + 1];
      if (!next) throw new Error(`CSS ${name} token has no function body in ${candidateCssFile}.`);
      if (next[0] === 'comment') {
        let afterComments = index + 1;
        while (tokens[afterComments]?.[0] === 'comment') afterComments += 1;
        if (tokens[afterComments]?.[0] === '(' || tokens[afterComments]?.[0] === 'brackets') throw new Error(`CSS comments between ${name} and its function body are not statically bounded in ${candidateCssFile}.`);
      }
      let argument;
      if (next[0] === 'brackets' && next[1].startsWith('(') && next[1].endsWith(')')) {
        argument = next[1].slice(1, -1);
        index += 1;
      } else if (next[0] === '(') {
        const close = findFunctionClose(tokens, index + 1);
        argument = tokens.slice(index + 2, close).map(part => part[1]).join('');
        index = close;
      } else {
        continue;
      }
      if (name === 'var') {
        assertCssVariableUse(argument, candidateCssFile, localProperties);
        continue;
      }
      const rawUrl = parseStaticCssUrl(argument, candidateCssFile);
      if (!rawUrl || /^(data:|https?:|#|\/\/)/i.test(rawUrl)) continue;
      const clean = rawUrl.split(/[?#]/)[0];
      let asset;
      if (clean.startsWith('/build/')) asset = clean.slice('/build/'.length);
      else if (clean.startsWith('/')) throw new Error(`Unsupported absolute CSS URL in ${candidateCssFile}: ${rawUrl}`);
      else asset = path.posix.normalize(path.posix.join(path.posix.dirname(candidateCssFile), clean));
      if (!asset.startsWith('assets/') || asset.includes('..')) throw new Error(`Unsafe candidate CSS URL in ${candidateCssFile}: ${rawUrl}`);
      const source = path.join(candidate, asset);
      if (!fs.existsSync(source)) throw new Error(`Candidate CSS URL asset missing: ${asset}`);
      const data = fs.readFileSync(source);
      const incumbentPath = path.join(incumbent, asset);
      if (fs.existsSync(incumbentPath)) {
        if (!data.equals(fs.readFileSync(incumbentPath))) throw new Error(`Candidate CSS URL collides with incumbent asset: ${asset}`);
      } else if (copied.has(asset)) {
        if (!data.equals(copied.get(asset))) throw new Error(`Candidate CSS URL collides with another adopted asset: ${asset}`);
      } else {
        copied.set(asset, data);
      }
    }
  });
}
function ruleAtRules(rule) {
  const ancestors = [];
  for (let parent = rule.parent; parent && parent.type !== 'root'; parent = parent.parent) if (parent.type === 'atrule') ancestors.unshift(parent);
  return ancestors;
}
function cssSelectorIdentity(rule, selector) {
  return JSON.stringify([ruleAtRules(rule).map(item => [item.name, item.params]), selector]);
}
function ownedSelector(selector) {
  const classes = [];
  selectorParser(ast => ast.walkClasses(node => classes.push(node.value))).processSync(selector);
  return classes.length > 0 && classes.some(name => ownedClasses.has(name)) && classes.every(name => ownedClasses.has(name) || /^svelte-[\w-]+$/.test(name));
}
function addOwnedRules(candidateCssFile, root, rules) {
  for (const { rule, selectors } of rules) {
    const ancestors = ruleAtRules(rule);
    let skip = false;
    for (const atRule of ancestors) {
      const name = atRule.name.toLowerCase();
      const params = atRule.params.trim().toLowerCase();
      if (name.includes('keyframes') || name === 'font-face' || name === 'property' || (name === 'layer' && /^(base|theme|components)\b/.test(params))) { skip = true; break; }
      if (!['layer', 'media', 'supports', 'container'].includes(name)) throw new Error(`Unsupported at-rule @${atRule.name} around owned utility selector in ${candidateCssFile}.`);
    }
    if (skip) continue;
    if (ancestors.some(item => item.name.toLowerCase() === 'layer') && !ancestors.some(item => item.name.toLowerCase() === 'layer' && /^utilities\b/i.test(item.params.trim()))) continue;
    const fresh = selectors.filter(selector => !baselineCssSelectors.has(cssSelectorIdentity(rule, selector)) && !adoptedSelectors.has(cssSelectorIdentity(rule, selector)));
    if (!fresh.length) continue;
    const clone = rule.clone({ selector: fresh.join(',') });
    collectRuleUrls(clone, candidateCssFile);
    let parent = root;
    for (const atRule of ancestors) {
      let child = parent.nodes?.find(node => node.type === 'atrule' && node.name === atRule.name && node.params === atRule.params);
      if (!child) {
        child = postcss.atRule({ name: atRule.name, params: atRule.params, nodes: [] });
        parent.append(child);
      }
      parent = child;
    }
    parent.append(clone);
    fresh.forEach(selector => adoptedSelectors.add(cssSelectorIdentity(rule, selector)));
  }
}
for (const [candidateCssFile, incumbentCssFile] of candidateCssToBaseline) {
  const candidatePath = path.join(candidate, candidateCssFile);
  if (!fs.existsSync(candidatePath)) throw new Error(`Candidate CSS missing: ${candidateCssFile}`);
  const source = fs.readFileSync(candidatePath, 'utf8');
  const previous = incumbentCssFile ? fs.readFileSync(path.join(incumbent, incumbentCssFile), 'utf8') : '';
  if (source === previous) continue;
  const candidateAst = postcss.parse(source, { from: candidateCssFile });
  const selectedRules = [];
  candidateAst.walkRules(rule => {
    const selectors = [];
    selectorParser(ast => ast.each(selector => {
      if (ownedSelector(selector.toString())) selectors.push(selector.toString());
    })).processSync(rule.selector);
    const fresh = selectors.filter(selector => !baselineCssSelectors.has(cssSelectorIdentity(rule, selector)) && !adoptedSelectors.has(cssSelectorIdentity(rule, selector)));
    if (fresh.length) selectedRules.push({ rule, selectors: fresh });
  });
  if (hasUnboundedClassExpression) {
    candidateAst.walkRules(rule => {
      const inUtilities = ruleAtRules(rule).some(item => item.name.toLowerCase() === 'layer' && /^utilities\b/i.test(item.params.trim()));
      if (!inUtilities) return;
      selectorParser(ast => ast.each(selector => {
        const selectorText = selector.toString();
        if (baselineCssSelectors.has(cssSelectorIdentity(rule, selectorText))) return;
        const classes = [];
        selector.walkClasses(node => classes.push(node.value));
        if (classes.length && !classes.some(name => ownedClasses.has(name))) throw new Error(`Unbounded class expression in owned Svelte sources prevents ruling out utility selector ${selectorText} in ${candidateCssFile}.`);
      })).processSync(rule.selector);
    });
  }
  if (!selectedRules.length) continue;
  if (/@import\b/i.test(source)) throw new Error(`CSS @import closure is not supported for owned stylesheet ${candidateCssFile}.`);
  const output = postcss.root();
  addOwnedRules(candidateCssFile, output, selectedRules);
  if (!output.nodes?.length) continue;
  const directory = path.posix.dirname(candidateCssFile);
  const baseName = path.posix.basename(candidateCssFile).replace(/\.css$/, '');
  const outputFile = path.posix.join(directory, `${baseName}${suffix}-owned.css`);
  if (fs.existsSync(path.join(incumbent, outputFile)) || copied.has(outputFile)) throw new Error(`Owned CSS output collision: ${outputFile}`);
  cssOutputs.push({ candidateCssFile, incumbentCssFile, outputFile, text: output.toString() });
}
for (const output of cssOutputs) copied.set(output.outputFile, Buffer.from(output.text));
if (cssOutputs.length) manifest[rootKey].css = [...new Set([...(manifest[rootKey].css ?? []), ...cssOutputs.map(output => output.outputFile)])];
const cssAdditions = cssOutputs.map(output => ({ ...output, sha256: sha(output.text) }));

const manifestBytesOut = Buffer.from(JSON.stringify(manifest, null, 2) + '\n');
const manifestPaths = Object.values(manifest).map(entry => entry.file).filter(Boolean);
if (new Set(manifestPaths).size !== manifestPaths.length) throw new Error('Release manifest entry collision.');
for (const file of copied.keys()) if (fs.existsSync(path.join(incumbent, file))) throw new Error(`Release output collides with incumbent asset: ${file}`);
// Complete manifest and CSS url() closure, rejecting missing inputs, unsafe
// paths, and collisions. All copied incumbent assets remain byte-identical.
const oldClosure = new Set(Object.values(oldManifest).flatMap(entry => [entry.file, ...(entry.css ?? []), ...(entry.assets ?? [])]).filter(Boolean));
for (const file of [...oldClosure]) {
  if (!file.endsWith('.css')) continue;
  const cssPath = path.join(incumbent, file);
  if (!fs.existsSync(cssPath)) throw new Error(`Baseline CSS missing: ${file}`);
  for (const match of fs.readFileSync(cssPath, 'utf8').matchAll(/url\(["']?([^"')]+)["']?\)/g)) {
    if (/^(data:|https?:|#)/.test(match[1])) continue;
    const raw = match[1].split(/[?#]/)[0];
    const dependency = raw.startsWith('/') ? raw.replace(/^\/build\//, '') : path.posix.normalize(path.posix.join(path.posix.dirname(file), raw));
    if (!dependency.startsWith('assets/') || dependency.includes('..')) throw new Error(`Unsafe baseline CSS URL: ${dependency}`);
    oldClosure.add(dependency);
  }
}
for (const file of oldClosure) if (!fs.existsSync(path.join(incumbent, file))) throw new Error(`Baseline closure missing: ${file}`);
for (const key of newTargets) {
  for (const asset of nextManifest[key].assets ?? []) {
    if (!asset.startsWith('assets/') || asset.includes('..')) throw new Error(`Unsafe candidate static asset path for ${key}: ${asset}`);
    const source = path.join(candidate, asset);
    if (!fs.existsSync(source)) throw new Error(`Candidate static asset missing: ${asset}`);
    const data = fs.readFileSync(source);
    const incumbentAsset = path.join(incumbent, asset);
    if (fs.existsSync(incumbentAsset)) {
      if (!data.equals(fs.readFileSync(incumbentAsset))) throw new Error(`Candidate static asset collides with incumbent path: ${asset}`);
      continue;
    }
    if (copied.has(asset)) throw new Error(`Candidate static asset collides with another output: ${asset}`);
    copied.set(asset, data);
  }
}
function releaseSource(file) {
  if (copied.has(file)) return copied.get(file);
  if (fs.existsSync(path.join(incumbent, file))) return fs.readFileSync(path.join(incumbent, file));
  const original = [...versionedOld].find(([, versioned]) => versioned === file)?.[0];
  if (original && fs.existsSync(path.join(incumbent, original))) return fs.readFileSync(path.join(incumbent, original));
  return null;
}
const releaseClosure = new Set(Object.values(manifest).flatMap(entry => [entry.file, ...(entry.css ?? []), ...(entry.assets ?? [])]).filter(Boolean));
for (const file of [...releaseClosure]) {
  if (!file.endsWith('.css')) continue;
  const data = releaseSource(file);
  if (!data) throw new Error(`Missing release CSS closure input: ${file}`);
  for (const match of data.toString('utf8').matchAll(/url\(["']?([^"')]+)["']?\)/g)) {
    if (/^(data:|https?:|#)/.test(match[1])) continue;
    const raw = match[1].split(/[?#]/)[0];
    const dependency = raw.startsWith('/') ? raw.replace(/^\/build\//, '') : path.posix.normalize(path.posix.join(path.posix.dirname(file), raw));
    if (!dependency.startsWith('assets/') || dependency.includes('..')) throw new Error(`Unsafe release CSS URL: ${dependency}`);
    releaseClosure.add(dependency);
  }
}
for (const file of releaseClosure) if (!releaseSource(file)) throw new Error(`Release static closure missing: ${file}`);

if (!fs.readFileSync(path.join(incumbent, 'manifest.json')).equals(mountedManifestBytes) || !fs.readFileSync(path.join(publicBuild, 'manifest.json')).equals(publicManifestBytes)) throw new Error('Baseline manifest changed before staging.');
// Stage only after all scope, ABI, closure and baseline preconditions passed.
// The release directory is never removed; exclusive creation protects races.
fs.mkdirSync(release, { recursive: false, mode: 0o700 });
fs.mkdirSync(path.join(release, 'build', 'assets'), { recursive: true, mode: 0o700 });
const stagedInventory = new Map();
for (const file of oldClosure) {
  const source = path.join(incumbent, file);
  const destination = path.join(release, 'build', file);
  fs.mkdirSync(path.dirname(destination), { recursive: true });
  fs.linkSync(source, destination);
  stagedInventory.set(file, sha(fs.readFileSync(source)));
}
for (const [file, data] of copied) {
  const destination = path.join(release, 'build', file);
  if (fs.existsSync(destination) || !data.length) throw new Error(`Release collision or empty asset: ${file}`);
  fs.mkdirSync(path.dirname(destination), { recursive: true });
  fs.writeFileSync(destination, data, { flag: 'wx', mode: 0o644 });
  stagedInventory.set(file, sha(data));
}
for (const file of releaseClosure) {
  const destination = path.join(release, 'build', file);
  if (fs.existsSync(destination)) continue;
  const data = releaseSource(file);
  if (!data) throw new Error(`Cannot stage release closure file: ${file}`);
  fs.mkdirSync(path.dirname(destination), { recursive: true });
  fs.writeFileSync(destination, data, { flag: 'wx', mode: 0o644 });
  stagedInventory.set(file, sha(data));
}
fs.writeFileSync(path.join(release, 'build', 'manifest.json'), manifestBytesOut, { flag: 'wx', mode: 0o644 });
// Recheck baseline manifests after output writes and hash all staged bytes.
if (!fs.readFileSync(path.join(incumbent, 'manifest.json')).equals(mountedManifestBytes) || !fs.readFileSync(path.join(publicBuild, 'manifest.json')).equals(publicManifestBytes)) throw new Error('Baseline manifest changed while staging.');
for (const [file, expected] of stagedInventory) if (sha(fs.readFileSync(path.join(release, 'build', file))) !== expected) throw new Error(`Staged hash mismatch: ${file}`);
const releaseManifestSha256 = sha(manifestBytesOut);
const newComponentEvidence = Object.fromEntries([...newComponentByName].map(([name, component]) => {
  const staticConsumers = Object.entries(nextManifest).filter(([, entry]) => (entry.imports ?? []).includes(component.key)).map(([key]) => key).sort();
  const dynamicConsumers = Object.entries(nextManifest).filter(([, entry]) => (entry.dynamicImports ?? []).includes(component.key)).map(([key]) => key).sort();
  const selectedConsumers = staticConsumers.filter(key => explicitlySelectedSource(key));
  const selectedDynamicConsumers = dynamicConsumers.filter(key => explicitlySelectedSource(key));
  if (selectedDynamicConsumers.length) throw new Error(`New component ${name} has selected dynamic-import consumers that cannot be safely rewritten: ${selectedDynamicConsumers.join(', ')}`);
  if (selectedConsumers.some(key => !transformed.has(key))) throw new Error(`Not every explicitly selected consumer of new component ${name} was rewritten.`);
  return [name, {
    candidateKey: component.key,
    candidateFile: component.entry.file,
    candidateSha256: sha(fs.readFileSync(path.join(candidate, component.entry.file))),
    sourcePath: component.sourcePath,
    releaseFile: newFileByKey.get(component.key),
    releaseSha256: sha(fs.readFileSync(path.join(release, 'build', newFileByKey.get(component.key)))),
    explicitlySelectedConsumers: selectedConsumers,
    unselectedCandidateConsumers: [...new Set([...staticConsumers, ...dynamicConsumers])].filter(key => !selectedConsumers.includes(key)),
  }];
}));
rootPatchEvidence.newComponentMappings = newComponentEvidence;
const rootPatchBytes = Buffer.from(JSON.stringify(rootPatchEvidence, null, 2) + '\n');
const staticVerification = {
  purpose: 'static preparation integrity only; not runtime proof',
  mountedBaselineManifestSha256: sha(mountedManifestBytes),
  publicBaselineManifestSha256: sha(publicManifestBytes),
  candidateManifestSha256: sha(candidateManifestBytes),
  stagedManifestSha256: releaseManifestSha256,
  ownershipMappings: Object.fromEntries([...ownedPairs].map(([key, result]) => [key, { candidate: result.next.entry.file, incumbent: result.old.entry.file, release: stagedByKey.get(key) }])),
  newTargetMappings: Object.fromEntries(newTargets.map(key => [key, { candidate: nextManifest[key].file, release: newFileByKey.get(key) }])),
  newComponentMappings: newComponentEvidence,
  pageLoaderMappings: rootLoaderEvidence,
  rootRuntimeExportMappings: rootAliasEvidence,
  communicationsGuideRuntime: communicationsRootGuideEvidence,
  routeOnlyMappings: routeOnlyEvidence,
  cssSlotMappings: Object.fromEntries(candidateCssToBaseline),
  preservedIncumbentRootCssSlots,
  ownedCssOutputs: cssOutputs.map(output => ({ candidateFile: output.candidateCssFile, incumbentFile: output.incumbentCssFile, releaseFile: output.outputFile, releaseSha256: sha(output.text) })),
  closureSha256: Object.fromEntries([...stagedInventory]),
};
const staticVerificationBytes = Buffer.from(JSON.stringify(staticVerification, null, 2) + '\n');
fs.writeFileSync(path.join(release, 'root-patch.json'), rootPatchBytes, { flag: 'wx', mode: 0o600 });
fs.writeFileSync(path.join(release, 'static-verification.json'), staticVerificationBytes, { flag: 'wx', mode: 0o600 });
const evidence = {
  purpose: 'communications candidate preparation only; not runtime or activation proof',
  baselineManifestSha256: sha(mountedManifestBytes),
  publicBaselineManifestSha256: sha(publicManifestBytes),
  candidateManifestSha256: sha(candidateManifestBytes),
  releaseManifestSha256,
  rootPatchArtifactSha256: sha(rootPatchBytes),
  staticVerificationArtifactSha256: sha(staticVerificationBytes),
  baselineRoot: rootOld.file,
  releaseRoot: rootFile,
  targetOwnership: Object.fromEntries([...ownedPairs].map(([key, result]) => [key, { candidateFile: result.next.entry.file, incumbentFile: result.old.entry.file, releaseFile: stagedByKey.get(key), componentName: result.next.entry.name ?? null }])),
  newTargets: Object.fromEntries(newTargets.map(key => [key, { candidateFile: nextManifest[key].file, releaseFile: newFileByKey.get(key) }])),
  newComponents: newComponentEvidence,
  importMappings: Object.fromEntries([...transformed].map(([key, result]) => [key, result.evidence])),
  cssSlotMappings: Object.fromEntries(candidateCssToBaseline),
  preservedIncumbentRootCssSlots,
  ownedCssRules: cssAdditions.map(item => ({
    candidateFile: item.candidateCssFile,
    incumbentFile: item.incumbentCssFile,
    releaseFile: item.outputFile,
    ownedClasses: [...ownedClasses],
    candidateSha256: sha(fs.readFileSync(path.join(candidate, item.candidateCssFile))),
    incumbentSha256: item.incumbentCssFile ? sha(fs.readFileSync(path.join(incumbent, item.incumbentCssFile))) : null,
    releaseSha256: item.sha256,
  })),
  files: Object.fromEntries([...stagedInventory].map(([file, hash]) => [file, hash])),
  stagedVersionedJavaScriptCount: [...copied.keys()].filter(file => file.endsWith('.js')).length,
  stagedOwnedCssCount: cssOutputs.length,
  immutableBaselineClosureCount: oldClosure.size,
  notes: [
    'Source ownership is explicit through TARGET_KEYS, OWNED_COMPONENT_NAMES, NEW_TARGET_KEYS, NEW_COMPONENT_NAMES, and ROUTE_ONLY_TARGET_KEYS.',
    'Exact candidate-key provider reuse requires byte-identical candidate/incumbent JavaScript; same-name variants remain separate.',
    'NEW_COMPONENT_NAMES=CommunicationsGuideTrigger stages only its explicitly selected compiled component entry; it does not add a page loader entry.',
    'Existing component import mappings require unique incumbent src/name selection and proven export bindings.',
    'Root bootstrap stays incumbent: only bounded route literals, exact guide tuples, and explicit page-loader entries are patched; candidate loader bodies are never adopted.',
    'Route-only pages patch incumbent string-literal/template-quasi URI prefixes only; candidate page bodies and CSS are not adopted for those callers.',
    'Incumbent CSS/binary bytes are retained; only missing explicit-source selectors are added to separate utility stylesheets, with URL closure collision checks.',
    'The app root pairs the one candidate stylesheet with the incumbent base slot; trailing incumbent release-specific CSS slots remain unchanged and hash-recorded.',
    'Preparation does not activate assets. Parent must compare this output schema with the selected activation tool and add required activation guards; this script does not claim compatibility with scheduling-specific activation evidence.',
    'Not directly compatible with applicant-scheduling activate.cjs: that tool hard-codes its release path and requires entryAfterSha256; this evidence records releaseRootSha256. A reviewed activation adapter is required.',
  ],
};
fs.writeFileSync(path.join(release, 'release-evidence.json'), JSON.stringify(evidence, null, 2), { flag: 'wx', mode: 0o600 });
console.log(JSON.stringify({ ...evidence, files: `${stagedInventory.size} SHA-256 entries` }, null, 2));
