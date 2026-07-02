<?php


namespace crm\service;

use Yii;
use crm\models\Invoice;
use yii\helpers\Json;
use yii\redis\Connection;

class SendDataService
{
	/**
	 * Отправка данных Invoice через Redis
	 * @return int Количество отправленных записей
	 */
	public function sendInvoiceData()
	{
		$sentCount = 0;
		
		try {
			// получаем все Invoice где is_upd = 1 и is_data_send = 0
			$invoices = Invoice::find()
				->where(['is_upd' => 1, 'is_data_send' => 0])
				->with('client')
				->all();
			
			if (empty($invoices)) {
				return 0;
			}
			
			$redis = $this->getRedisConnection();
			
			if (!$redis) {
				Yii::error('Не удалось подключиться к Redis');
				return 0;
			}
			
			$queueKey = 'siteRedis';
			
			foreach ($invoices as $invoice) {
				// проверяем наличие клиента
				if (!$invoice->client) {
					Yii::warning('Invoice #' . $invoice->id . ' не имеет клиента');
					continue;
				}
				
				// формируем данные для отправки
				$data = [
					'created_at' => $invoice->created_at,
					'id' => $invoice->id,
					'client_name' => $invoice->client->name,
					'inn' => $invoice->client->inn,
					'kpp' => $invoice->client->kpp,
					'sum' => $invoice->sum
				];
				
				// отправляем данные
				$jsonData = Json::encode($data);
				$redis->lpush($queueKey, $jsonData);
				
				$invoice->is_data_send = 1;
				if ($invoice->save(false)) {
					$sentCount++;
				} else {
					Yii::error('Не удалось обновить Invoice #' . $invoice->id . ': ' . Json::encode($invoice->getErrors()));
				}
			}
			
		} catch (\Exception $e) {
			Yii::error('Ошибка отправки данных через Redis: ' . $e->getMessage());
		}
		
		return $sentCount;
	}
	
	/**
	 * Получение подключения к Redis через компонент Yii2 Redis
	 * @return Connection|false
	 */
	private function getRedisConnection()
	{
		$params = Yii::$app->params['diadoc'];
		
		if (empty($params['redisHost'])) {
			return false;
		}
		
		try {
			$config = [
				'class' => Connection::class,
				'hostname' => $params['redisHost'],
				'port' => $params['redisPort'],
				'database' => $params['redisDb'],
			];
			
			if (!empty($params['redisPassword'])) {
				$config['password'] = $params['redisPassword'];
			}
			
			$redis = Yii::createObject($config);
			
			// проверяем подключение
			$redis->open();
			
			return $redis;
			
		} catch (\Exception $e) {
			Yii::error('Ошибка подключения к Redis: ' . $e->getMessage());
			return false;
		}
	}
}