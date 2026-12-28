export default {
  common: {
    name: 'ስም', description: 'መግለጫ', actions: 'ድርጊቶች', edit: 'አርትዕ', delete: 'ሰርዝ',
    save: 'አስቀምጥ', cancel: 'ተው', phone: 'ስልክ', email: 'ኢሜይል', address: 'አድራሻ',
    confirm: 'እርግጠኛ ነዎት?', language: 'ቋንቋ'
  },
  nav: {
    title: 'ክምችት', subtitle: 'የአስተዳደር ሥርዓት', dashboard: 'ዳሽቦርድ', products: 'ምርቶች',
    categories: 'ምድቦች', suppliers: 'አቅራቢዎች', sales: 'ሽያጮች', stockMovements: 'የክምችት እንቅስቃሴ',
    reports: 'ሪፖርቶች', users: 'ተጠቃሚዎች', settings: 'ቅንብሮች', logout: 'ውጣ', user: 'ተጠቃሚ', role: 'ሚና'
  },
  login: {
    title: 'ወደ መለያዎ ይግቡ', subtitle: 'ስማርት የክምችት አስተዳደር ሥርዓት',
    email: 'ኢሜይል አድራሻ', password: 'የይለፍ ቃል', remember: 'አስታውሰኝ', forgot: 'የይለፍ ቃልዎን ረሱ?',
    resetHelp: 'የይለፍ ቃል በኢሜይል ማስተካከል አልተዘጋጀም። ይህን ሥርዓት የሚያስተዳድረውን ሰው ያነጋግሩ።',
    submit: 'ግባ',
    invalid: 'የተሳሳተ መረጃ', tooMany: 'በጣም ብዙ የመግቢያ ሙከራዎች። ለአንድ ደቂቃ ጠብቀው እንደገና ይሞክሩ።',
    error: 'በመግባት ጊዜ ስህተት ተከስቷል።'
  },
  dashboard: {
    title: 'ዳሽቦርድ', subtitle: 'እንኳን ደህና መጡ! የንግድዎ አጠቃላይ እይታ',
    totalProducts: 'ጠቅላላ ምርቶች', todaysRevenue: 'የዛሬ ገቢ', lowStockItems: 'ዝቅተኛ ክምችት ያላቸው',
    todaysSales: 'የዛሬ ሽያጭ', lowStockAlert: 'የዝቅተኛ ክምችት ማስጠንቀቂያ',
    lowStockCount: '{count} ምርት(ቶች) ክምችታቸው እያለቀ ነው', sku: 'SKU', units: '{count} አሃዶች', min: 'ዝቅተኛ'
  },
  categories: {
    title: 'ምድቦች', subtitle: 'የምርት ምድቦችን ያስተዳድሩ', add: 'ምድብ ጨምር', edit: 'ምድብ አርትዕ',
    saveError: 'ምድቡን በማስቀመጥ ላይ ስህተት'
  },
  suppliers: {
    title: 'አቅራቢዎች', subtitle: 'የምርት አቅራቢዎችዎን ያስተዳድሩ', add: 'አቅራቢ ጨምር', edit: 'አቅራቢ አርትዕ',
    saveError: 'አቅራቢውን በማስቀመጥ ላይ ስህተት'
  },
  users: {
    title: 'ተጠቃሚዎች', subtitle: 'መለያዎችን ይፍጠሩ፣ ሚና ይመድቡ እና መዳረሻን ይቆጣጠሩ', add: 'ተጠቃሚ አክል',
    role: 'ሚና', status: 'ሁኔታ', active: 'ንቁ', disabled: 'የታገደ', disable: 'አግድ', reactivate: 'እንደገና አንቃ', you: 'እርስዎ',
    password: 'የይለፍ ቃል (ቢያንስ 12 ቁምፊዎች)', confirmPassword: 'የይለፍ ቃል ያረጋግጡ', create: 'ተጠቃሚ ፍጠር',
    confirmDisable: '{name} ይታገድ? ከመለያው ይወጣል እና መግባት አይችልም።',
    promoteTitle: '{name}ን አስተዳዳሪ አድርግ', promoteHelp: 'አስተዳዳሪዎች ሌሎች መለያዎችን ጨምሮ ሙሉ ቁጥጥር አላቸው። ለማረጋገጥ የራስዎን የይለፍ ቃል ያስገቡ።',
    yourPassword: 'የእርስዎ የይለፍ ቃል', promote: 'አስተዳዳሪ አድርግ', loadError: 'ተጠቃሚዎችን መጫን አልተቻለም።'
  },
  settings: {
    title: 'ቅንብሮች', subtitle: 'የመለያዎን ዝርዝር እና የይለፍ ቃል ያስተዳድሩ', profile: 'መገለጫ',
    emailAddress: 'ኢሜይል አድራሻ', currentPasswordEmail: 'አሁን ያለው የይለፍ ቃል (ኢሜይል ለመቀየር ያስፈልጋል)',
    saveProfile: 'መገለጫ አስቀምጥ', saving: 'በማስቀመጥ ላይ...', changePassword: 'የይለፍ ቃል ቀይር',
    currentPassword: 'አሁን ያለው የይለፍ ቃል', newPassword: 'አዲስ የይለፍ ቃል (ቢያንስ 12 ቁምፊዎች)',
    confirmPassword: 'አዲስ የይለፍ ቃል ያረጋግጡ', updatePassword: 'የይለፍ ቃል አዘምን', updating: 'በማዘመን ላይ...',
    profileUpdated: 'መገለጫው ተዘምኗል።', passwordUpdated: 'የይለፍ ቃል ተዘምኗል። በሌሎች መሣሪያዎች ላይ ወጥተዋል።',
    wrong: 'የሆነ ችግር ተፈጥሯል። እባክዎ እንደገና ይሞክሩ።'
  }
}
