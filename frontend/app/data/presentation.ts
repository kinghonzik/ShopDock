export interface NavLink {
  label: string
  to: string
  accent?: boolean
}

export interface HomeTile {
  title: string
  description: string
  link: string
}

export interface HomeGalleryImage {
  src: string
  alt: string
}

export interface ServiceFact {
  label: string
  value: string
}

export interface ServiceInfoList {
  title: string
  items: string[]
  tone?: 'default' | 'muted' | 'alert'
}

export interface ServicePricingTable {
  title: string
  rows: Array<{
    label: string
    price: string
  }>
}

export interface ServiceSection {
  title: string
  price?: string
  oldPrice?: string
  image: string
  imageAlt: string
  secondaryImage?: string
  secondaryImageAlt?: string
  body: string[]
  bullets?: string[]
  facts?: ServiceFact[]
  lists?: ServiceInfoList[]
  pricingTables?: ServicePricingTable[]
}

export interface ServicePageContent {
  title: string
  intro: string[]
  sections: ServiceSection[]
  seoTitle: string
  seoDescription: string
  highlights?: ServiceFact[]
}

export const defaultContact = {
  companyName: 'Lucie Kováříková',
  email: 'info@lkkosmetika.cz',
  phone: '+420 731 481 191',
  street: 'Česká Bělá 122',
  city: 'Česká Bělá',
  zip: '582 61',
  ico: '888 28 808',
  instagram: 'https://www.instagram.com/',
  facebook: 'https://www.facebook.com/Kosmetika-Pardubice-111444871170600',
}

export const navigationLinks: NavLink[] = [
  { label: 'Úvod', to: '/' },
  { label: 'O mně', to: '/o-mne' },
  { label: 'Kosmetika', to: '/kosmetika' },
  { label: 'Mezoterapie', to: '/mezoterapie' },
  { label: 'Lash & Brow Bar', to: '/brow-lash-bar' },
  { label: 'Depilace', to: '/depilace' },
  { label: 'Kontakt', to: '/kontakt' },
  { label: 'E-shop', to: '/eshop/products' },
]

export const homeHero = {
  name: 'Lucie Kováříková',
  services: 'Kosmetika · Lash & Brow Bar · Depilace',
}

export const homeTiles: HomeTile[] = [
  {
    title: 'Kosmetické služby',
    description: 'Pracuji s italskou farmaceutickou kosmetikou PhysioNatura, která využívá pro výrobu své kosmetiky extrakty z červených hroznů odrůd Negroamaro a Primitivo a extrakty z odrůdy oliv Croatia. Ve složení používá bezpečné konzervanty a neobsahuje parabeny a silikony.',
    link: '/kosmetika',
  },
  {
    title: 'Pedikúra',
    description: 'Klasická mokrá pedikúra se stala absolutní špičkou v péči o chodidla a je stále oblíbenou metodou již desítky let. Začíná koupelí nohou v teplé lázni se změkčujícími přísadami. Během této doby dojde k uvolnění nečistot z nehtových lůžek a změkčení otlaků nohou. Součástí celé procedury je i peeling a relaxační masáž chodidel a lýtek.',
    link: '/pedikura',
  },
  {
    title: 'Mezoterapie',
    description: 'Jedná se o nejvyhledávanější neinvazivní metodu, pro dosažení mladšího vzhledu. Metoda účinně stimuluje tvorbu vlastního kolagenu a elastinu. Mikrojehličky zajistí několikanásobně vyšší vstřebání aktivních látek a výraznější efekt v porovnání s aplikací látek v podobě krémů.',
    link: '/mezoterapie',
  },
  {
    title: 'Brow & Lash Bar',
    description: 'Správná úprava obočí se stala velice významným trendem, přijďte do mého salónu vybrat správný tvar pomocí architektury obočí. Lash lifting je speciální úprava přirozených řas, které se natočí, opticky prodlouží, obarví a vyživí.',
    link: '/brow-lash-bar',
  },
  {
    title: 'Depilace',
    description: 'Nabízím všechny druhy depilací, dámské i pánské, depiluji jak samostržnými vosky, roll on vosky, tak cukrovou pastou, která je mnohem šetrnější. Na některé partie mám oblíbený vosk, na některé cukrovou pastu, ale vždy se domluvím s klientem, kterou metodu upřednostňuje.',
    link: '/depilace',
  },
]

export const footerServiceLinks = homeTiles.map(tile => ({
  label: tile.title,
  to: tile.link,
}))

export const homeWelcome = {
  title: 'Ráda Vás přivítám ve svém salonu v České Bělé',
  paragraphs: [
    'Kontraindikace k ošetření jsou jakákoliv infekce v obličeji, otevřené a nezhojené rány v obličeji, chirurgický nebo dermatologický zákrok v obličeji (v krátkém období), opar, nachlazení a kašel.',
    'Lucie Kováříková je frekventantkou kosmetického institutu z Hradce Králové, kde zakončila profesní zkouškou akreditovaný kurz kosmetička pod záštitou ministerstva školství, mládeže a tělovýchovy.',
  ],
}

export const homeGalleryImages: HomeGalleryImage[] = [
  { src: '/img/gallery/bio-Henna.jpg', alt: 'Barvení obočí bio hennou' },
  { src: '/img/gallery/lash-lifting2.jpg', alt: 'Lash lifting' },
  { src: '/img/gallery/mezoterapie.jpg', alt: 'Mezoterapie' },
  { src: '/img/gallery/depilace-pastou.jpg', alt: 'Depilace cukrovou pastou' },
  { src: '/img/gallery/depilace-intim-partie2.jpg', alt: 'Brazilská depilace' },
  { src: '/img/gallery/liftingove-kosmeticke-osetreni.jpg', alt: 'Kosmetické ošetření' },
  { src: '/img/gallery/oboci_laminace.jpg', alt: 'Úprava obočí' },
  { src: '/img/gallery/cotton.jpg', alt: 'Detail z prostředí salonu' },
]

export const aboutParagraphs = [
  'Jsem frekventantkou kosmetického institutu v Hradci Králové, kde jsem úspěšně zakončila profesní zkouškou akreditovaný kosmetický kurz pod záštitou ministerstva školství, mládeže a tělovýchovy.',
  'Dále jsem se pak vzdělávala v oboru a rozšiřovala si služby dalšími nadstavbovými kurzy jako například kurz depilace cukrovou pastou, mezoterapie, chemický peeling, liftingová masáž obličeje, mikromasáž očního okolí, péče o aknózní pleť, lash lifting a úprava obočí bio Hennou, laminace obočí.',
  'Kurzy nekončím, svoji práci miluji a mojí největší vášní je sledovat vývoj tohoto odvětví.',
  'Těším se na kurz depilace ve Španělsku, jelikož tam jsou největší mistři tohoto oboru. Chtěla bych se v depilacích zdokonalovat a jednou si třeba v Čechách otevřít depilační centrum, kam budou klienti moct chodit jako k lékaři a na počkání dostat svou službu v příjemném, až lázeňském prostředí, podobně jako tomu je například v Americe, kde se depilacemi proslavily sestry J., ale to už je jiný příběh.',
]

export const servicePages: Record<string, ServicePageContent> = {
  kosmetika: {
    title: 'Kosmetické služby',
    seoTitle: 'Kosmetické služby a ošetření pleti',
    seoDescription: 'Kosmetická ošetření pleti od hydratace přes problematickou pleť až po liftingové procedury.',
    intro: [
      'Pracuji s italskou farmaceutickou kosmetikou PhysioNatura, která využívá pro výrobu své kosmetiky extrakty z červených hroznů odrůd Negroamaro a Primitivo a extrakty z odrůdy oliv Croatia. Ve složení používá bezpečné konzervanty a neobsahuje parabeny a silikony.',
    ],
    sections: [
      {
        title: 'Řada z tokajských vinných hroznů pro hydrataci Grape – Hyaluron',
        price: '690 Kč / 105 min',
        image: '/img/kosmetika/k-1.jpg',
        imageAlt: 'Hydratační kosmetické ošetření Grape – Hyaluron',
        body: [
          'Stárnutí kůže je komplexní, genetický a biochemický proces ve kterém hrajou klíčovou roli volné radikály. Řada Solanie Grape – Hyaluron obsahuje speciální TO Complex s vysokým obsahem polyfenolů, je schopen neutralitzovat škodlivé volné radikály v kožních buňkách, aby zpomalil proces stárnutí.',
          'TO Complex obsahuje speciální složky na olejové bázi a jejich účinek dotváří kyselina hyaluronová, takže hloubkově hydratuje tkáně odpovědné za vzhled zdravé pokožky.',
        ],
        lists: [
          {
            title: 'Pro koho je toto ošetření vhodné?',
            items: [
              'Tato řada je vhodná pro všechny typy pleti – snese ji citlivá, mastná i suchá až alipická pleť.',
              'Pokud nevíte, které ošetření si pro začátek vybrat, je Grape – Hyaluron dobrá první volba. Proto ji uvádím na první místo a doporučuji s ní začít.',
              'Je to ideální ošetření pro normální typ pleti, kde není potřeba nic řešit hlouběji.',
              'Při této proceduře poznám, jestli je pro Vás dále vhodnější jiné ošetření, které bude řešit lépe Váš typ pleti. V každém případě se k této řadě můžete kdykoliv vracet a prokládat ji jinými procedurami.',
            ],
          },
          {
            title: 'Ošetření zahrnuje',
            items: [
              'jemné dočištění tvaru obočí a barvení obočí, barvení řas',
              'depilaci horního rtu cukrovou pastou',
              'čištění pleti pro odstranění nečistot a make-upu pomocí Grape – Hyaluron foamy cleanser',
              'krémový peeling s kousky hroznových jadérek',
              'tonizaci Grape – Hyaluron tonikem',
              'masáž obličeje, krku a dekoltu s přidáním séra s výtažky z hroznových jadérek',
              'mikromasáž očního okolí pomocí Aloe – Ginkgo eye cream',
              'povrchové čištění UZ špachtlí a ruční dočištění pleti',
              'Grape – Hyaluron masku a závěrečný výživný krém Grape – Hyaluron',
            ],
          },
        ],
      },
      {
        title: 'Řada z černého mýdla pro problematickou pleť Black Soap',
        price: '790 Kč / 105 min',
        image: '/img/kosmetika/k-2.jpg',
        imageAlt: 'Kosmetické ošetření Black Soap',
        body: [
          'Seboroická pokožka je jedním z hlavních problémů v kosmetických salonech, který se neobjevuje pouze u mladé generace, ale i u dospělých. Povrch pokožky je pokryt extra mazem a blokuje zdravé procesy, jako je dýchání pokožky a pronikání účinných látek. Ošetření tohoto typu pleti je velmi složitý proces, který vyžaduje hluboké znalosti složek kosmetických produktů od profesionálních kosmetiček.',
          'Černé mýdlo je historickou magickou zbraní kosmetických salonů při léčbě seboroických typů pleti. Je to také jedna z nejlepších voleb k léčbě akné, zánětů a nečistot pro doma. Jeho alkalická hodnota pH dokáže zjemnit pokožku, ichtyol redukuje zarudnutí a příznivě působí při zánětech, akné a podrážděné pokožce.',
          'Černé mýdlo Solanie redukuje svědění kůže, mírní záněty a má silné antibakteriální účinky. Pomáhá obnovit normální tvorbu kožního mazu a zmatňuje povrch pokožky. Složka levandulového oleje chrání vlhkost pokožky během procesu čištění.',
        ],
        lists: [
          {
            title: 'Pro koho je toto ošetření vhodné?',
            items: [
              'Seborrhoea sicca – smíšený poměr mazu a vody, šupiny, zarudnutí a napětí po kontaktu s vodou, velké póry hnědé/šedé barvy, lesknoucí se povrch pleti (tzv. smíšená pleť)',
              'Seborrhoea oleosa – pleť se leskne mastnotou, velké póry, sklon tvořit komedony; péče orientovaná hlavně na čištění pleti',
            ],
          },
          {
            title: 'Ošetření zahrnuje',
            items: [
              'jemné dočištění tvaru obočí a barvení obočí, barvení řas',
              'čištění pleti pro odstranění nečistot a make-upu pomocí Black Soap',
              'pěnový peeling Mango – Rice AHA facial',
              'tonizaci Black tonikem',
              'změkčující masku Lipamin deep purifying cream s přídavkem akcelerátor gelu nebo parafinový zábal (záleží na stavu pleti)',
              'povrchové čištění UZ špachtlí a ruční dočištění pleti',
              'sérum proti začervenání pleti, gelovou masku Seboherbal fitomask a závěrečný krém Solanie Redness neutralizující zklidňující krém',
            ],
          },
        ],
      },
      {
        title: 'Řada pro obnovu a harmonizaci pleti s AHA kyselinami',
        price: '890 Kč / 105 min',
        image: '/img/kosmetika/k-3.jpg',
        imageAlt: 'Kosmetické ošetření s AHA kyselinami',
        body: [
          'Jde o speciální luxusní ošetření, při kterém ovocné kyseliny ztenčují vaši ztluštělou zrohovatělou vrstvu, takže pokožka může dýchat a nečistoty se snadno vylučují. Vaše velké póry jsou zjemněny a povrch pokožky je rovnoměrnější. Aktivují se fyziologické procesy, které mohou redukovat jemné povrchové linie a omlazovat váš vzhled.',
          'Unikátní přípravky, které mají inhibiční účinek na pigmentaci pokožky, redukují nepříjemné tmavé skvrny a nerovnoměrnou barvu. Tímto ošetřením se dá řešit jak akné, vrásky, tak pigmentace.',
          'Je to jedna z nejoblíbenějších procedur pro obnovu pleti pro svou účinnost, jelikož jde nejvíce do hloubky. Doporučujeme ji pro podzimní nebo zimní období pro její UV citlivý účinek.',
        ],
        lists: [
          {
            title: 'Pro koho je toto ošetření vhodné?',
            items: [
              'ke zlepšení stavu pigmentované, problematické nebo stárnoucí pleti',
              'k dosažení nebo udržení mladistvého vzhledu pleti',
              'věková skupina 20+',
            ],
          },
          {
            title: 'Ošetření zahrnuje',
            items: [
              'jemné dočištění tvaru obočí, barvení obočí a řas',
              'depilaci horního rtu cukrovou pastou',
              'čištění pleti pomocí Aloe Vera Intensiv Cleansing Foam',
              'pěnový peeling Mango – Rice AHA facial a tonizaci Phyto tonikem',
              'AHA Peel 10% serum',
              'kompresní masku s Liquid 9% a gelovou masku s Alfa-Hydroxy kyselinami pro zvýšení vstřebání sér',
              'masáž dekoltu s přidáním séra s vitamínem C',
              'ruční čištění pleti a tonizaci antibakteriálním tonikem',
              'zapracování séra s vitamínem C pomocí UZ špachtle',
              'krém s Q10 pro oční okolí, zklidňující alginátovou masku a závěrečný krém s UV filtrem',
            ],
          },
        ],
      },
      {
        title: 'Řada 3 Peptides superkomplex pro mezoterapeutický efekt bez jehel a masáž Kryo lžícemi',
        price: '950 Kč / 105 min',
        image: '/img/kosmetika/k-4.jpg',
        imageAlt: 'Peptidové kosmetické ošetření',
        secondaryImage: '/img/kosmetika/k-5.jpg',
        secondaryImageAlt: 'Kryo lžíce pro chladovou masáž',
        body: [
          'Řada Solanie 3 Peptides nabízí efektivní řešení pro dámy, které se bojí jehel používaných při lékařských estetických ošetřeních. Omlazující efekt podobný botoxu bude snadno dostupný i u vás doma s produkty mezoterapie Solanie.',
          'Při ošetření ledovou lžičkou Kryo můžeme tlakem na energetické body na obličeji a kombinací chladové terapie lymfatické stimulační masáže dosáhnout osvěžujícího, uvolňujícího, velkolepého výsledku.',
        ],
        lists: [
          {
            title: 'Na co je tato řada zaměřená',
            items: [
              'zpevnění pleti, vyhlazení vrásek a obnovení hustoty pleti',
              'snížení hloubky vrásek v důsledku stažení obličejových svalů',
              'okamžitou a velkolepou hydrataci různých vrstev pokožky',
              'optimalizaci produkce kožního mazu a snížení zánětlivých procesů na povrchu kůže',
              'minimalizaci zarudnutí pokožky a nepříjemného podráždění na citlivé pokožce',
            ],
          },
          {
            title: 'Ošetření zahrnuje',
            items: [
              'jemné dočištění tvaru obočí, barvení obočí a řas',
              'depilaci horního rtu cukrovou pastou',
              'čištění pleti pomocí Aloe Vera Intensiv Cleansing Foam',
              'enzymatický peeling gel',
              'aplikaci 3 Peptides Complex Pro Relax Wrinkless + Pro Calm Redless',
              'masáž obličeje a dekoltu 3 Peptides Pro Firm Recovering Mask s mikromasáží očního okolí pomocí Kryo lžící',
              'povrchové čištění UZ špachtlí a ruční dočištění pleti',
              'Alginat Botox Effect Mask a závěrečný krém Peptide – In Booster Ceramid 24 Cream Plus',
            ],
          },
        ],
      },
      {
        title: 'Řada z arganových rostlinných kmenových buněk pro konturování a lifting pomocí Gua Sha',
        price: '990 Kč / 105 min',
        image: '/img/kosmetika/k-6.jpg',
        imageAlt: 'Arganové liftingové ošetření Gua Sha',
        secondaryImage: '/img/kosmetika/k-8.jpg',
        secondaryImageAlt: 'Kámen Gua Sha z růžového křemene',
        body: [
          'Mezi moderními kosmetickými metodami bylo jedním z nejslibnějších objevů realizace účinku rostlinných kmenových buněk na pokožku. Dodávají buňkám odpovědným za produkci pokožky vitalitu a sílu, a tak omlazují pokožku.',
          'Produktová řada Solanie Argan využívá rostlinné kmenové buňky získané z arganového dřeva k boji proti známkám stárnutí pleti. Na rozdíl od jiných produktů péče o pleť pronikají její bylinné složky do dermis a omlazují kožní buňky v místě chrono-stárnutí.',
          'Holistická masáž růžovým křemenem kamenem Gua Sha snižuje napětí v obličejových svalech, zlepšuje cirkulaci lymfy a metabolismus. To vytváří pružnější a pevnější pokožku.',
        ],
        lists: [
          {
            title: 'Komu ji doporučujeme?',
            items: [
              'pro vrásčitou, slabě fungující suchou pleť, aby byla mladistvá a měla ostřejší kontury',
              'věková skupina 35+',
            ],
          },
          {
            title: 'Ošetření zahrnuje',
            items: [
              'jemné dočištění tvaru obočí, barvení obočí a řas',
              'depilaci horního rtu cukrovou pastou',
              'čištění jemným krémovým pleťovým mlékem pro odstranění nečistot a make-upu',
              'pěnový peeling Mango – Rice AHA facial a tonizaci Phyto tonikem',
              'intenzivní liftingovou masáž obličeje a dekoltu s přidáním Argan Plant Stem Cells Renew Serum pomocí kamene Gua Sha',
              'povrchové čištění UZ špachtlí a ruční dočištění pleti',
              'arganové sérum zapracované pomocí UZ špachtle',
              'alginátovou arganovou masku pro zapouzdření aktivních látek a závěrečný Argan Plant Stem Cells Relax Cream',
            ],
          },
        ],
      },
    ],
  },
  pedikura: {
    title: 'Pedikúra',
    seoTitle: 'Pedikúra',
    seoDescription: 'Základní mokrá pedikúra kosmetikou Peclavus s relaxační masáží chodidel a lýtek.',
    intro: [
      'Pedikúra kosmetikou Peclavus.',
    ],
    highlights: [
      { label: 'Délka ošetření', value: 'cca 60 minut' },
      { label: 'Cena', value: '350 Kč' },
      { label: 'Lakování nehtů', value: '+ 50 Kč' },
    ],
    sections: [
      {
        title: 'Základní mokrá pedikúra',
        price: '350 Kč / cca 60 min',
        image: '/img/gallery/cotton.jpg',
        imageAlt: 'Pedikúra a péče o chodidla',
        body: [
          'Toto ošetření se především zaměřuje na úpravu nehtů, odstranění odumřelé kůže na chodidlech a masáži, která uleví od bolesti a uvolní napětí v končetinách.',
          'Peeling odstraní suchou kůži v oblasti bérce a zanechá tak vaše nohy hydratované a omlazené.',
          'Zažijete příjemnou relaxační masáž chodidel a lýtek, která trvá minimálně 10 maximálně však 20 minut. Čím pravidelněji mě navštěvujete, tím delší máte masáž. Doporučuji opakovat po čtyřech až šesti týdnech.',
        ],
        lists: [
          {
            title: 'Ošetření zahrnuje',
            items: [
              'solnou lázeň 10 až 20 minut',
              'důkladné osušení a dezinfekci',
              'ošetření kůžičky, vyčištění nehtového valu a nečistot pod nehtem',
              'zkrácení, zapilování a vyleštění nehtů',
              'odstranění odumřelé vrstvy kůže',
              'peeling a masáž chodidel a lýtek',
            ],
          },
          {
            title: 'Absolutní kontraindikace',
            items: [
              'erysipel (růže)',
              'mykózy',
              'bradavice',
              'akutní forma bércového vředu',
              'tromby',
            ],
            tone: 'alert',
          },
          {
            title: 'Částečné kontraindikace',
            items: [
              'křečové žíly',
              'vysoký krevní tlak',
              'cukrovka',
              'obezřetnost u osob, které užívají léky na ředění krve',
            ],
            tone: 'muted',
          },
        ],
      },
    ],
  },
  mezoterapie: {
    title: 'Mezoterapie',
    seoTitle: 'Mezoterapie a mikrojehličkování',
    seoDescription: 'Mezoterapie dermaperem Dermica of Switzerland pro pigmentaci, jizvy, akné i jemné vrásky.',
    intro: [
      'Ke své práci používám kvalitní dermapero značky Dermica of Switzerland, které má bezkonkurenční sílu v motoru. 900 vpichů za sekundu pomocí 12ti jehel zapracují sérum do kůže. Vpichy vytvoří na kůži mikrotraumata, buňky se začnou obnovovat, aby zahojily poraněnou tkáň a nastává tvorba vlastního kolagenu.',
      'Procedura reguluje nadměrný pigment, zlepšuje stav akné, zmírňuje a vyhlazuje jemné vrásky, zlepšuje elasticitu a sílu kůže, zlepšuje stav jizev - hlavně po akné/neštovicích ale i strie a celkově omlazuje pleť, krk a dekolt.',
      'Po této proceduře se nedoporučuje 24 hod aplikovat make-up a také se na 2-3 dny vyhnout slunění včetně solárií.',
    ],
    highlights: [
      { label: 'Délka ošetření', value: 'cca 60 minut' },
      { label: '1 ošetření', value: '2 500 Kč' },
      { label: 'Kúra 3 ošetření', value: '6 500 Kč' },
    ],
    sections: [
      {
        title: 'Goldpen',
        price: '2 500 Kč / cca 60 min',
        image: '/img/goldpen.jpg',
        imageAlt: 'Mezoterapie dermaperem Goldpen',
        body: [
          'Mezoterapie kvalitním švýcarským dermaperem – goldpen.',
          'Je vyžadováno opakování po 14ti dnech ve třech až čtyřech cyklech pro ideální výsledky. U strií osm až deset opakování.',
        ],
        lists: [
          {
            title: 'Ošetření zahrnuje',
            items: [
              'čištění a tonizaci pleti',
              'první zapracování kyseliny hyaluronové dermaperem',
              'druhé a třetí zapracování vhodného séra MD:ceuticals',
              'závěrečnou hojivou masku a pozákrokový krém SPF 50 MD:ceuticals',
            ],
          },
          {
            title: 'Opakování',
            items: [
              'po 14 dnech ve třech až čtyřech cyklech pro ideální výsledky',
              'u strií osm až deset opakování',
            ],
            tone: 'muted',
          },
        ],
      },
      {
        title: 'MD:ceuticals',
        image: '/img/mezoterapie2.jpg',
        imageAlt: 'Péče po mezoterapii',
        body: [
          'Pro ošetření dermaperem používám britskou značku MD ceutikals, která byla vyvinuta farmakology, dermatology a lékaři estetické a anti-agingové medicíny vědeckého oddělení společnosti Scientist Skinlab.',
          'Vlastní výrobní linky a výzkumná laboratoř společnosti se nacházejí ve městě Stockport, hrabství Cheshire ve Velké Británii, při výrobě se přísně dodržují světoznámé standardy britské kvality.',
          'Řada MD Complex se skládá z produktů pro péči o starší kůži obličeje a těla obsahujících ty nejaktivnější a nejnezbytnější látky, které mají antioxidační, ochranné, hydratační, obnovující, posilující a anti-agingové účinky.',
        ],
        lists: [
          {
            title: 'Kontraindikace k ošetření',
            items: [
              'jakákoliv infekce v obličeji',
              'otevřené a nezhojené rány v obličeji',
              'chirurgický nebo dermatologický zákrok v obličeji v krátkém období',
              'špatná srážlivost krve, těhotenství, autoimunitní onemocnění a cukrovka',
              'akné v aktivní fázi, herpes simplex a herpes zoster',
              'užívání retinolu 72 hodin před procedurou',
              'opar, nachlazení a kašel',
            ],
            tone: 'alert',
          },
        ],
      },
    ],
  },
  'brow-lash-bar': {
    title: 'Lash & Brow Bar',
    seoTitle: 'Lash lifting a úprava obočí',
    seoDescription: 'Precizní úprava obočí, bio henna a lash lifting s důrazem na přirozený výsledek.',
    intro: [
      'Jedná se o precizní úpravu obočí pomocí architektury obočí – vyměřování nitěmi a speciálním pravítkem, ale vždy se vychází z Vašeho přirozeného tvaru. Okolní chloupky se doladí depilací voskem. Obočí tvoří rám obličeje, vyjadřuje emoce, a je tak důležitou linií v obličeji.',
      'Ráda s Vámi najdu Váš ideální tvar. Henna na kůži vydrží 7 – 10 dní, tam kde kůži chrání chloupky o něco déle. Na chloupcích vydrží 3-4 týdny. Tvar obočí, díky depilaci, vydrží přibližně 3 týdny.',
      'Lash lifting boom je metoda krásné úpravy přirozených řas, která není tak tvrdá jako úmělé řasy. Přitom oči nádherně prokouknou a tak perfektně doplní úpravu obočí. 24 hod po aplikaci se nedoporučuje použít řasenku, aby sérum na řasách působilo co nejdéle.',
    ],
    highlights: [
      { label: 'Bio henna', value: 'cca 90 minut / 550 Kč' },
      { label: 'Lash lifting', value: 'cca 90 minut / 550 Kč' },
      { label: 'Efekt lash liftingu', value: '6 až 8 týdnů' },
    ],
    sections: [
      {
        title: 'Barvení obočí bio hennou',
        price: '550 Kč / cca 90 min',
        oldPrice: '750 Kč',
        image: '/img/bio-Henna2.jpg',
        imageAlt: 'Barvení obočí bio hennou',
        body: [
          'Součástí procedury je precizní úprava pomocí architektury obočí.',
          'Pro dámy, které z různých důvodů odmítají tetování obočí je úprava bio Hennou ideální řešení.',
        ],
        lists: [
          {
            title: 'Co je dobré vědět',
            items: [
              'henna na kůži vydrží 7 až 10 dní, tam kde kůži chrání chloupky o něco déle',
              'na chloupcích vydrží 3 až 4 týdny',
              'tvar obočí díky depilaci vydrží přibližně 3 týdny',
              '2. až 3. týden si klientka obočí pouze jemně dokresluje například tužkou a 4. týden přijde opět na úpravu',
            ],
          },
        ],
      },
      {
        title: 'Lash lifting Bomb',
        price: '550 Kč / cca 90 min',
        oldPrice: '750 Kč',
        image: '/img/lash-lifting.jpg',
        imageAlt: 'Lash lifting',
        body: [
          'Vaše řasy budou krásně přirozeně natočené, silnější, hustší a opticky prodloužené / načerněné. Efekt vydrží 6-8 týdnů.',
          'Když pak řasy nalíčíte, věřím, že Vás pohled ohromí.',
        ],
        lists: [
          {
            title: 'Kontraindikace',
            items: [
              'folikulitida',
              'oční infekce',
              'ekzém v blízkosti očí',
              'suché nebo vodnaté oči',
              'zánět, poranění nebo otok v oblasti aplikace',
              'nedávná aplikace a senná rýma',
              'po laserové operaci počkat 6 týdnů po 2. zákroku',
              'po eye liftingu počkat 4-6 měsíců',
            ],
            tone: 'alert',
          },
        ],
      },
    ],
  },
  depilace: {
    title: 'Depilace',
    seoTitle: 'Depilace voskem a cukrovou pastou',
    seoDescription: 'Depilace cukrovou pastou, roll-on voskem a šetrným voskem Cirépil pro dámy i pány.',
    intro: [
      'Dnes patří odstraňování chloupků k běžné hygieně dam i mužů. Stále je nejčastější praktikou holení, což je škoda, jelikož při holení odstraňujeme pouze chloupky nad kůží. Při depilaci se odstraňují chloupky i s kořínky.',
      'Chloupek, který potom naroste, je mladý a má jemnou špičku, která na dotek není tolik drsná, jako dospělý seříznutý chloupek žiletkou. První depilace vydrží zhruba 3 týdny a je více bolestivá. Pravidelná depilace je méně bolestivá a intervaly opakování se prodlužují na 4 – 6 týdnů.',
      'Brazilská depilace je metoda odstranění chloupků určená pro intimní partie těla a třísla. Znamená tedy celkovou likvidaci pubického ochlupení.',
    ],
    highlights: [
      { label: 'Interval opakování', value: '4 až 6 týdnů' },
      { label: 'Ideální délka chloupků', value: '5 až 10 mm' },
      { label: 'Metody', value: 'cukrová pasta, Starpil, Cirépil' },
    ],
    sections: [
      {
        title: 'Dámská brazilská depilace',
        image: '/img/depilace-neutral.jpg',
        imageAlt: 'Dámská brazilská depilace',
        body: [
          'Jedná se o depilaci intimních partií. Chloupky se vytrhávají i s kořínkem z folikulu. Vzhledem k citlivosti těchto partií je nejvhodnějším materiálem pro brazilskou depilaci cukrová pasta, která nepoškodí jemnou pokožku a sliznice v těchto oblastech.',
          'Pravá brazilská depilace znamená kompletní odstranění chloupků. V Evropě se ale pod pojmem brazilská depilace označuje i taková depilace, při které se v pubické oblasti ponechá ochlupení tvořící určitý tvar.',
        ],
        lists: [
          {
            title: 'Ošetření zahrnuje',
            items: [
              'Brazilská depilace se provádí bez spodního prádla a připomíná návštěvu gynekologa',
              'ideální délka chloupků je 5 až 10 mm',
              'partie se dezinfikují tonikem před depilací, osuší a zapudrují speciálním pudrem',
              'poté je nanášena cukrová pasta a chloupky se vytrhávají i s kořínky pomocí depilačních proužků nebo cukrovou pastou samotnou',
              'po depilaci je pokožka ošetřena zklidňujícím a čisticím tonikem',
            ],
          },
          {
            title: 'Druhy',
            items: [
              'Landing strip – úzký proužek',
              'Triangle – trojúhelník',
              'Brazil Hollywood – odstranění veškerého pubického ochlupení',
              'Brazil Special – nabízí možnost různých tvarů a barev',
            ],
            tone: 'muted',
          },
        ],
      },
      {
        title: 'Depilace cukrovou pastou',
        image: '/img/depilace-pastou2.jpg',
        imageAlt: 'Depilace cukrovou pastou',
        body: [],
        pricingTables: [
          {
            title: 'Ceník depilace cukrovou pastou',
            rows: [
              { label: 'Obličej', price: '300 Kč' },
              { label: 'Horní ret / brada', price: '150 Kč' },
              { label: 'Podpaží / třísla', price: '250 Kč' },
              { label: 'Předloktí / lýtka', price: '250 Kč' },
              { label: 'Celé ruce', price: '300 Kč' },
              { label: 'Celé nohy', price: '700 Kč' },
              { label: 'Brazilská depilace dámská', price: '700 Kč' },
              { label: 'Brazilská depilace pánská', price: '700 Kč' },
              { label: 'Záda', price: '700 Kč' },
              { label: 'Hrudník pánský', price: '450 Kč' },
              { label: 'Břicho pánské', price: '450 Kč' },
            ],
          },
        ],
      },
      {
        title: 'Depilace roll-on voskem Starpil',
        image: '/img/depilace-voskem2.jpg',
        imageAlt: 'Depilace roll-on voskem',
        body: [],
        pricingTables: [
          {
            title: 'Ceník depilace roll-on voskem Starpil',
            rows: [
              { label: 'Předloktí / lýtka', price: '250 Kč' },
              { label: 'Celé ruce', price: '300 Kč' },
              { label: 'Celé nohy', price: '500 Kč' },
              { label: 'Záda', price: '400 Kč' },
              { label: 'Hrudník pánský', price: '400 Kč' },
              { label: 'Břicho pánské', price: '400 Kč' },
            ],
          },
        ],
      },
      {
        title: 'Depilace šetrným samostržným voskem Cirépil',
        image: '/img/gallery/depilace-pastou.jpg',
        imageAlt: 'Depilace šetrným voskem Cirépil',
        body: [],
        pricingTables: [
          {
            title: 'Ceník depilace šetrným samostržným voskem Cirépil',
            rows: [
              { label: 'Obličej', price: '300 Kč' },
              { label: 'Horní ret / brada', price: '100 Kč' },
              { label: 'Chloupky v nose', price: '70 Kč' },
            ],
          },
        ],
      },
    ],
  },
}
