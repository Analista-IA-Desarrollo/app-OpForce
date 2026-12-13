<!DOCTYPE html
	PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml"
	style="font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; box-sizing: border-box; font-size: 14px; margin: 0;">
	<head>
		<title>{{ config('areas.brand.name', 'OpForce') }} @yield('title')</title>
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">

		<style type="text/css">
			table {
			    -premailer-cellpadding: 0;
			    -premailer-cellspacing: 0;
			    -premailer-width: 100%;
			}
			body, table.body-wrap, table.main {
				-webkit-font-smoothing: antialiased;
				-webkit-text-size-adjust: none;
				width: 100% !important;
				height: 100%;
				line-height: 1.6em;
				padding: 0 !important;
				font-family: 'Helvetica Neue',Helvetica,Arial,sans-serif; 
				box-sizing: border-box;
				font-size: 14px;
				background-color: #f6f6f6; 
				margin: 0;
			}
			table.main {
				border-radius: 3px;
				background-color: #fff;
				border: 1px solid #e9e9e9;
			}

			table.body-wrap td.container > div.content{
				box-sizing: border-box; 
				max-width: 600px;
				display: block;
				margin: 0 auto;
				padding: 20px;
			}

			table.main tr.title td.alert{
				font-weight: 500;
				font-size: 16px;
				color: #fff; 
				vertical-align: top;
				text-align: center; 
				border-radius: 3px 3px 0 0;
				margin: 0; 
				padding: 20px;
			}

			table.main tr.title td.alert-warning{
				background-color: #FF9F00;
			}
			table.main tr.title td.alert-info{
				background-color: #43b6d8;
			}

			td.content-wrap{
				padding: 20px;
			}
			td.content-block{
				padding: 0px 5px;
			}
			td.footer{
				font-size: 12px;
				display: flex;
				justify-content: flex-end;
				align-items: center;
				padding: 0px 5px;
				line-height: 1.2;
			}

			/* Buttons */
			.action {
			    -premailer-cellpadding: 0;
			    -premailer-cellspacing: 0;
			    -premailer-width: 100%;
			    margin: 30px auto;
			    padding: 0;
			    text-align: center;
			    width: 100%;
			}
			.btn {
			    -webkit-text-size-adjust: none;
			    border-radius: 4px;
			    color: #fff;
			    display: inline-block;
			    overflow: hidden;
			    text-decoration: none;
			}
			.btn-blue,
			.btn-primary {
			    background-color: #2d3748;
			    border-bottom: 8px solid #2d3748;
			    border-left: 18px solid #2d3748;
			    border-right: 18px solid #2d3748;
			    border-top: 8px solid #2d3748;
			}
			.btn-green,
			.btn-success {
			    background-color: #006a2f;
			    border-bottom: 8px solid #006a2f;
			    border-left: 18px solid #006a2f;
			    border-right: 18px solid #006a2f;
			    border-top: 8px solid #006a2f;
			}
			.btn-red,
			.btn-error {
			    background-color: #d93135;
			    border-bottom: 8px solid #d93135;
			    border-left: 18px solid #d93135;
			    border-right: 18px solid #d93135;
			    border-top: 8px solid #d93135;
			}
		</style>

		@yield('head')
	</head>

	<body itemscope itemtype="http://schema.org/EmailMessage">
		<table class="body-wrap">
			<tr>
				<td class="container">
					<div class="content">
						<table class="main" cellpadding="0" cellspacing="0">
							<tr class="title">
								@yield('tituloMensaje')
							</tr>
							<tr>
								<td class="content-wrap">
									@yield('mensaje')
								</td>
							</tr>
							<tr>
								<td class="footer">
									<small>
										{{ config('areas.brand.name', 'OpForce') }}&copy; powered by <a
											href="https://www.dihekesoftware.com" target="_blank"><i>DihekeSoft</i></a>
									</small>
									<img src="{{ $message->embed(public_path('assets/images/logo-brand.png')) }}" alt="{{ config('areas.brand.name', 'OpForce') }}">
								</td>
							</tr>
						</table>
					</div>
				</td>
			</tr>
		</table>
	</body>
</html>
