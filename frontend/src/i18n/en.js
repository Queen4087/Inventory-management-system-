export default {
  common: {
    name: 'Name', description: 'Description', actions: 'Actions', edit: 'Edit', delete: 'Delete',
    save: 'Save', cancel: 'Cancel', phone: 'Phone', email: 'Email', address: 'Address',
    confirm: 'Are you sure?', language: 'Language'
  },
  nav: {
    title: 'Inventory', subtitle: 'Management System', dashboard: 'Dashboard', products: 'Products',
    categories: 'Categories', suppliers: 'Suppliers', sales: 'Sales', stockMovements: 'Stock Movements',
    reports: 'Reports', users: 'Users', settings: 'Settings', logout: 'Logout', user: 'User', role: 'Role'
  },
  login: {
    title: 'Sign in to your account', subtitle: 'Smart Inventory Management System',
    email: 'Email address', password: 'Password', remember: 'Remember me', forgot: 'Forgot your password?',
    resetHelp: 'Password reset by email is not set up. Contact the person who manages this system.',
    submit: 'Sign in',
    invalid: 'Invalid credentials', tooMany: 'Too many sign-in attempts. Wait a minute and try again.',
    error: 'An error occurred during sign in.'
  },
  dashboard: {
    title: 'Dashboard', subtitle: "Welcome back! Here's your business overview",
    totalProducts: 'Total Products', todaysRevenue: "Today's Revenue", lowStockItems: 'Low Stock Items',
    todaysSales: "Today's Sales", lowStockAlert: 'Low Stock Alert',
    lowStockCount: '{count} product(s) are running low on stock', sku: 'SKU', units: '{count} units', min: 'Min'
  },
  categories: {
    title: 'Categories', subtitle: 'Manage product categories', add: 'Add Category', edit: 'Edit Category',
    saveError: 'Error saving category'
  },
  suppliers: {
    title: 'Suppliers', subtitle: 'Manage your product suppliers', add: 'Add Supplier', edit: 'Edit Supplier',
    saveError: 'Error saving supplier'
  },
  users: {
    title: 'Users', subtitle: 'Create accounts, assign roles and control access', add: 'Add User',
    role: 'Role', status: 'Status', active: 'Active', disabled: 'Disabled', disable: 'Disable', reactivate: 'Reactivate', you: 'You',
    password: 'Password (at least 12 characters)', confirmPassword: 'Confirm password', create: 'Create User',
    confirmDisable: 'Disable {name}? They will be signed out and unable to sign in.',
    promoteTitle: 'Make {name} an administrator', promoteHelp: 'Administrators have full control, including over other accounts. Enter your own password to confirm.',
    yourPassword: 'Your password', promote: 'Make administrator', loadError: 'Could not load users.'
  },
  settings: {
    title: 'Settings', subtitle: 'Manage your account details and password', profile: 'Profile',
    emailAddress: 'Email address', currentPasswordEmail: 'Current password (required to change email)',
    saveProfile: 'Save Profile', saving: 'Saving...', changePassword: 'Change Password',
    currentPassword: 'Current password', newPassword: 'New password (at least 12 characters)',
    confirmPassword: 'Confirm new password', updatePassword: 'Update Password', updating: 'Updating...',
    profileUpdated: 'Profile updated.', passwordUpdated: 'Password updated. Other devices have been signed out.',
    wrong: 'Something went wrong. Please try again.'
  }
}
