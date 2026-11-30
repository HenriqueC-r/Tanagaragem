// Marcas e modelos disponibilizados pela API pública da FIPE.

const FIPE_API = 'https://parallelum.com.br/fipe/api/v1'

const FIPE_TYPES = {
  car: 'carros',
  motorcycle: 'motos',
  utility: 'carros',
  van: 'carros',
  truck: 'caminhoes',
}

const POPULAR_BRANDS = {
  car: [
    'Chevrolet',
    'Fiat',
    'Volkswagen',
    'Ford',
    'Toyota',
    'Honda',
    'Hyundai',
    'Jeep',
    'Renault',
    'Nissan',
    'BMW',
    'Mercedes-Benz',
    'Audi',
    'Peugeot',
    'Citroen',
    'BYD',
    'Mitsubishi',
    'Kia',
    'Volvo',
    'Chery',
    'Ram',
  ],
  motorcycle: [
    'Honda',
    'Yamaha',
    'Suzuki',
    'Kawasaki',
    'BMW',
    'Triumph',
    'Dafra',
    'Haojue',
    'Royal Enfield',
    'Shineray',
    'Harley-Davidson',
    'KTM',
  ],
  truck: [
    'Mercedes-Benz',
    'Volkswagen',
    'Volvo',
    'Scania',
    'Iveco',
    'DAF',
    'Ford',
    'Agrale',
    'MAN',
  ],
}

const VERSION_MARKERS = new Set([
  'abs',
  'activ',
  'attractive',
  'badlands',
  'bros',
  'cl',
  'dx',
  'elx',
  'essence',
  'ex',
  'exl',
  'fan',
  'fire',
  'freestyle',
  'freedom',
  'gl',
  'gls',
  'glx',
  'gt',
  'gts',
  'hia',
  'l',
  'limited',
  'lt',
  'ltz',
  'lx',
  'ls',
  'mile',
  'mille',
  'p2',
  'premier',
  'se',
  'sporting',
  'start',
  'titan',
  'titanium',
  'trekking',
  'xlt',
  'xls',
  'xrs',
  'xsi',
  'xtr',
  'zen',
])

const normalize = (text) =>
  String(text)
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()

function splitModelAndVersion(name, category) {
  const tokens = name.trim().split(/\s+/)
  const motorcycleModelTokens =
    category === 'motorcycle' && /^\d{2,4}$/.test(tokens[1] || '') ? 2 : 1
  const modelTokens = Math.min(motorcycleModelTokens, tokens.length)

  for (let index = modelTokens; index < tokens.length; index++) {
    const token = tokens[index]
    const normalized = normalize(token).replace(/[.,]/g, '')
    const isEngineSize = /^\d(?:\.\d)?(?:l|cc)?$/i.test(token) || /^\d{1,2}v$/i.test(token)
    if (isEngineSize || VERSION_MARKERS.has(normalized)) {
      return {
        model: tokens.slice(0, index).join(' '),
        version: tokens.slice(index).join(' '),
      }
    }
  }

  return { model: name, version: '' }
}

async function fetchCatalog(path) {
  const response = await fetch(`${FIPE_API}/${path}`, {
    headers: { Accept: 'application/json' },
  })

  if (!response.ok) {
    throw new Error(`A API da FIPE respondeu com status ${response.status}`)
  }

  return response.json()
}

export async function fetchVehicleBrands(category) {
  const type = FIPE_TYPES[category]
  if (!type) throw new Error('Tipo de veículo inválido para buscar marcas')

  const brands = await fetchCatalog(`${type}/marcas`)

  if (!Array.isArray(brands) || brands.some((brand) => !brand.codigo || !brand.nome)) {
    throw new Error('A API da FIPE devolveu uma lista de marcas inválida')
  }

  const popular = POPULAR_BRANDS[category] || POPULAR_BRANDS.car
  const options = brands
    .filter((brand) => popular.some((name) => normalize(brand.nome).includes(normalize(name))))
    .map((brand) => ({
      label: brand.nome,
      value: brand.nome,
      code: String(brand.codigo),
    }))

  return [...options, { label: 'Outro', value: 'Outro', code: null }]
}

export async function fetchVehicleModels(category, brandCode) {
  const type = FIPE_TYPES[category]
  if (!type) throw new Error('Tipo de veículo inválido para buscar modelos')

  const response = await fetchCatalog(`${type}/marcas/${encodeURIComponent(brandCode)}/modelos`)
  const models = response?.modelos

  if (!Array.isArray(models) || models.some((model) => !model.codigo || !model.nome)) {
    throw new Error('A API da FIPE devolveu uma lista de modelos inválida')
  }

  return groupVehicleModels(
    models.map((model) => model.nome),
    category,
  )
}

export function groupVehicleModels(names, category) {
  const groups = new Map()
  const firstWordCounts = new Map()

  if (category !== 'motorcycle') {
    for (const name of names) {
      const firstWord = name.trim().split(/\s+/)[0]
      firstWordCounts.set(firstWord, (firstWordCounts.get(firstWord) || 0) + 1)
    }
  }

  for (const name of names) {
    const [firstWord, ...remainingWords] = name.trim().split(/\s+/)
    const hasModelFamily = (firstWordCounts.get(firstWord) || 0) >= 5
    const { model, version } = hasModelFamily
      ? { model: firstWord, version: remainingWords.join(' ') }
      : splitModelAndVersion(name, category)
    const group = groups.get(model) || { label: model, value: model, versions: [] }

    if (version && !group.versions.includes(version)) group.versions.push(version)
    groups.set(model, group)
  }

  return Array.from(groups.values()).map((group) => ({
    ...group,
    versions: group.versions.map((version) => ({ label: version, value: version })),
  }))
}
