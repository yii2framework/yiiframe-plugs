<?php
namespace yiiframe\plugs\forms; use Yii; use yii\base\Model; use common\enums\StatusEnum; use common\enums\AccessTokenGroupEnum; class PurchaseForm extends Model { public $id; public $domain; public $ip; public $name; public function rules() { return [ [['name', 'domain'], 'safe'], ]; } public function attributeLabels() { return [ 'domain' => '域名', 'ip' => 'IP', 'name' => '插件名称', ]; } }
