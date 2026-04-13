const groupNameByHandle: Record<string, string> = {
  'typ-produktu': 'Typ produktu',
  'oblast-pouziti': 'Oblast použití',
  ucinek: 'Účinek',
  'typ-pleti': 'Typ pleti',
  pouziti: 'Použití',
}

const valueNameByHandle: Record<string, string> = {
  serum: 'Sérum',
  krem: 'Krém',
  maska: 'Maska',
  peeling: 'Peeling',
  gel: 'Gel',
  tonikum: 'Tonikum',
  olej: 'Olej',
  mleko: 'Mléko',
  pena: 'Pěna',
  barva: 'Barva',
  pigment: 'Pigment',
  doplnky: 'Doplňky',
  oblicej: 'Obličej',
  ruce: 'Ruce',
  oboci: 'Obočí',
  rasy: 'Řasy',
  vlasy: 'Vlasy',
  telo: 'Tělo',
  hydratace: 'Hydratace',
  cisteni: 'Čištění',
  regenerace: 'Regenerace',
  'anti-age': 'Anti-age',
  zklidneni: 'Zklidnění',
  rozjasneni: 'Rozjasnění',
  vyziva: 'Výživa',
  problematicka: 'Problematická',
}

const labelOverrides: Record<string, string> = {
  'Oblast pouziti': 'Oblast použití',
  Ucinek: 'Účinek',
  Krem: 'Krém',
  Mleko: 'Mléko',
  Pena: 'Pěna',
  Doplnky: 'Doplňky',
  Oblicej: 'Obličej',
  Oboci: 'Obočí',
  Rasy: 'Řasy',
  Telo: 'Tělo',
  Cisteni: 'Čištění',
  Zklidneni: 'Zklidnění',
  Rozjasneni: 'Rozjasnění',
  Vyziva: 'Výživa',
  Problematicka: 'Problematická',
}

const brandOverrides: Record<string, string> = {
  'beautiful-brows': 'Beautiful Brows',
}

export function displayGroupName(handle: string, fallback: string) {
  return groupNameByHandle[handle] ?? labelOverrides[fallback] ?? fallback
}

export function displayValueName(handle: string, fallback: string) {
  return valueNameByHandle[handle] ?? labelOverrides[fallback] ?? fallback
}

export function displayBrandName(slug: string | null | undefined, fallback: string) {
  if (slug && brandOverrides[slug]) {
    return brandOverrides[slug]
  }

  return fallback
}
