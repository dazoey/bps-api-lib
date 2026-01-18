import { createRouter, createWebHistory } from 'vue-router'

const router = createRouter({
	history: createWebHistory(import.meta.env.BASE_URL),
	scrollBehavior(to, from, savedPosition) {
		return savedPosition || { left: 0, top: 0 }
	},
	routes: [
		{
			path: '/',
			name: 'Domains',
			component: () => import('../views/Domain.vue'),
			meta: {
				title: 'List Domain',
			},
		},
		{
			path: '/mapping',
			name: 'MappingList',
			component: () => import('../views/Mapping.vue'),
			meta: {
				title: 'Mapping',
			},
		},
		{
			path: '/mapping/create',
			name: 'MappingCreate',
			component: () => import('../views/MappingForm.vue'),
			props: { isEdit: false }
		},
		{
			path: '/mapping/:id/edit',
			name: 'MappingEdit',
			component: () => import('../views/MappingForm.vue'),
			props: route => ({ isEdit: true, id: Number(route.params.id) })
		},
		{
			path: '/datas',
			name: 'Data',
			component: () => import('../views/Data.vue'),
			meta: {
				title: 'List Data',
			},
		},
		{
			path: '/domains',
			name: 'Domain',
			component: () => import('../views/Domain.vue'),
			meta: {
				title: 'List Domain',
			},
		},
		{
			path: '/subject-categories',
			name: 'Subject Category',
			component: () => import('../views/SubjectCategory.vue'),
			meta: {
				title: 'List Kategori Subjek',
			},
		},
		{
			path: '/subjects',
			name: 'Subject',
			component: () => import('../views/Subject.vue'),
			meta: {
				title: 'List Subjek',
			},
		},
		{
			path: '/periods',
			name: 'Period',
			component: () => import('../views/Period.vue'),
			meta: {
				title: 'List Periode',
			},
		},
		{
			path: '/derived-periods',
			name: 'Derived Period',
			component: () => import('../views/DerivedPeriod.vue'),
			meta: {
				title: 'List Turunan Periode',
			},
		},
		{
			path: '/units',
			name: 'Unit',
			component: () => import('../views/Unit.vue'),
			meta: {
				title: 'List Unit',
			},
		},
		{
			path: '/variables',
			name: 'Variable',
			component: () => import('../views/Variable.vue'),
			meta: {
				title: 'List Variabel',
			},
		},
		{
			path: '/vertical-variables',
			name: 'Vertical Variable',
			component: () => import('../views/VerticalVariable.vue'),
			meta: {
				title: 'List Vertical Variabel',
			},
		},
		{
			path: '/derived-variables',
			name: 'Derived Variable',
			component: () => import('../views/DerivedVariable.vue'),
			meta: {
				title: 'List Turunan Variabel',
			},
		},

		{
			path: '/error-404',
			name: '404 Error',
			component: () => import('../views/Errors/FourZeroFour.vue'),
			meta: {
				title: '404 Error',
			},
		},

		{
			path: '/signin',
			name: 'Signin',
			component: () => import('../views/Auth/Signin.vue'),
			meta: {
				title: 'Signin',
			},
		},
		{
			path: '/signup',
			name: 'Signup',
			component: () => import('../views/Auth/Signup.vue'),
			meta: {
				title: 'Signup',
			},
		},
	],
})

export default router

router.beforeEach((to, from, next) => {
	document.title = `SISKURTANNAS | BPS API`
	next()
})
