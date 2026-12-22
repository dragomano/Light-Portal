import { defineConfig } from 'vitepress'

export default defineConfig({
  lang: 'ar', // https://gist.github.com/Josantonius/b455e315bc7f790d14b136d61d9ae469
  description: 'توثيق Light Portal عبر الإنترنت',
  themeConfig: {
    nav: [
      { text: 'الرئيسية', link: '/' },
      { text: 'مقدمة', link: '/intro' },
      { text: 'أمثلة', link: '/examples' },
      { text: 'سجل التغييرات', link: '/changelog' },
    ],
    outline: {
      label: 'في هذه الصفحة',
    },
    docFooter: {
      prev: 'الصفحة السابقة',
      next: 'الصفحة التالية',
    },
    darkModeSwitchLabel: 'المظهر',
    lightModeSwitchTitle: 'التبديل إلى موضوع الضوء',
    darkModeSwitchTitle: 'التبديل إلى السمة المظلمة',
    sidebarMenuLabel: 'القائمة',
    returnToTopLabel: 'العودة إلى الأعلى',
    langMenuLabel: 'تغيير اللغة',
    lastUpdated: { text: 'آخر تحديث' },
    notFound: {
      title: 'الصفحة غير موجودة',
      quote: 'لكن إذا لم تغيّر اتجاهك وواصلت البحث، فقد ينتهي بك المطاف حيث تتجه.',
      linkLabel: 'الانتقال إلى الصفحة الرئيسية',
      linkText: 'العودة إلى الصفحة الرئيسية',
    },
    search: {
      options: {
        translations: {
          button: {
            buttonText: 'البحث',
            buttonAriaLabel: 'البحث',
          },
          modal: {
            displayDetails: 'عرض قائمة مفصلة',
            resetButtonTitle: 'إعادة تعيين البحث',
            backButtonTitle: 'إغلاق البحث',
            noResultsText: 'لا توجد نتائج لـ',
            footer: {
              selectText: 'لتحديد',
              navigateText: 'للتنقل',
              closeText: 'أن يغلق',
            },
          },
        },
      },
    },
  },
})
