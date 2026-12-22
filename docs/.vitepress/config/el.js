import { defineConfig } from 'vitepress'

export default defineConfig({
  lang: 'el', // https://gist.github.com/Josantonius/b455e315bc7f790d14b136d61d9ae469
  description: 'Διαδικτυακή τεκμηρίωση του Light Portal',
  themeConfig: {
    nav: [
      { text: 'Αρχική', link: '/' },
      { text: 'Εισαγωγή', link: '/intro' },
      { text: 'Παραδείγματα', link: '/examples' },
      { text: 'Αρχείο καταγραφής αλλαγών', link: '/changelog' },
    ],
    outline: {
      label: 'Σε αυτήν τη σελίδα',
    },
    docFooter: {
      prev: 'Προηγούμενη σελίδα',
      next: 'Επόμενη σελίδα',
    },
    darkModeSwitchLabel: 'Εμφάνιση',
    lightModeSwitchTitle: 'Εναλλαγή σε φωτεινό θέμα',
    darkModeSwitchTitle: 'Εναλλαγή σε σκοτεινό θέμα',
    sidebarMenuLabel: 'Μενού',
    returnToTopLabel: 'Επιστροφή στην κορυφή',
    langMenuLabel: 'Αλλαγή γλώσσας',
    lastUpdated: { text: 'Τελευταία ενημέρωση' },
    notFound: {
      title: 'Η ΣΕΛΙΔΑ ΔΕΝ ΒΡΕΘΗΚΕ',
      quote: 'Αλλά αν δεν αλλάξετε κατεύθυνση και αν συνεχίσετε να ψάχνετε, μπορεί να καταλήξετε εκεί που πηγαίνετε.',
      linkLabel: 'Μετάβαση στην αρχική σελίδα',
      linkText: 'Επιστροφή στην αρχική σελίδα',
    },
    search: {
      options: {
        translations: {
          button: {
            buttonText: 'Αναζήτηση',
            buttonAriaLabel: 'Αναζήτηση',
          },
          modal: {
            displayDetails: 'Εμφάνιση λεπτομερούς λίστας',
            resetButtonTitle: 'Επαναφορά αναζήτησης',
            backButtonTitle: 'Κλείσιμο αναζήτησης',
            noResultsText: 'Δεν υπάρχουν αποτελέσματα για',
            footer: {
              selectText: 'επέλεξε',
              navigateText: 'να πλοηγηθείς',
              closeText: 'να κλείσεις',
            },
          },
        },
      },
    },
  },
})
