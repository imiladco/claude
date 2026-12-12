/* بلوک «فرم ورود دروازه»؛ پیش‌نمایش از سرور (همان Form::render) */
const { registerBlockType } = wp.blocks;
const { InspectorControls, useBlockProps } = wp.blockEditor;
const { PanelBody, TextControl, SelectControl, ToggleControl } = wp.components;
const ServerSideRender = wp.serverSideRender;

const SIDES = [
	{ label: 'مطابق تنظیمات افزونه', value: '' },
	{ label: 'چپ فرم', value: 'end' },
	{ label: 'راست فرم', value: 'start' },
	{ label: 'بدون تصویر', value: 'none' },
];
const MOBILE = [
	{ label: 'مطابق تنظیمات افزونه', value: '' },
	{ label: 'پنهان', value: 'hide' },
	{ label: 'بالای فرم', value: 'top' },
];

registerBlockType( 'darvazeh/login', {
	edit( { attributes: a, setAttributes: set } ) {
		const props = useBlockProps();
		return (
			<div { ...props }>
				<InspectorControls>
					<PanelBody title="متن‌ها">
						<TextControl label="عنوان" help="خالی: از تنظیمات افزونه" value={ a.title } onChange={ ( title ) => set( { title } ) } />
						<TextControl label="زیرعنوان" value={ a.subtitle } onChange={ ( subtitle ) => set( { subtitle } ) } />
						<TextControl label="متن دکمه" value={ a.button } onChange={ ( button ) => set( { button } ) } />
						<ToggleControl label="نمایش لوگو" checked={ a.showLogo } onChange={ ( showLogo ) => set( { showLogo } ) } />
					</PanelBody>
					<PanelBody title="تصویر" initialOpen={ false }>
						<SelectControl label="جای تصویر" value={ a.imageSide } options={ SIDES } onChange={ ( imageSide ) => set( { imageSide } ) } />
						<SelectControl label="تصویر در موبایل" value={ a.imageMobile } options={ MOBILE } onChange={ ( imageMobile ) => set( { imageMobile } ) } />
					</PanelBody>
					<PanelBody title="پس از ورود" initialOpen={ false }>
						<TextControl label="انتقال به" type="url" help="خالی: تنظیمات افزونه یا همین صفحه" value={ a.redirect } onChange={ ( redirect ) => set( { redirect } ) } />
					</PanelBody>
				</InspectorControls>
				<div style={ { pointerEvents: 'none' } }>
					<ServerSideRender block="darvazeh/login" attributes={ a } />
				</div>
			</div>
		);
	},
	save: () => null,
} );
