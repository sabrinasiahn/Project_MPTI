<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Services\GeminiClient;
use Illuminate\Support\Facades\Http;
class OmniRegressionTest extends TestCase {
 protected function setUp():void { parent::setUp(); config(['services.omniroute.key'=>'test','services.omniroute.model'=>'zed-hosted/gemini-3.8-flash','services.gemini.key'=>'stale','services.gemini.model'=>'stale']); Http::preventStrayRequests(); }
 public function test_observed_complete_json_fence_is_parsed_but_prose_is_not():void {
 $this->assertSame(['nomor'=>'001'],GeminiClient::jsonObject("```json\n{\"nomor\":\"001\"}\n```"));
 foreach(['prefix {"nomor":"001"}','[]','null','```json\n{}\n``` trailing'] as $bad) $this->assertNull(GeminiClient::jsonObject($bad));
 }
 public function test_empty_schema_and_arguments_are_objects_and_omni_wins():void {
 Http::fake(['*'=>Http::response(['choices'=>[['finish_reason'=>'stop','message'=>['content'=>'ok']]]])]);
 app(GeminiClient::class)->generate(['contents'=>[['role'=>'model','parts'=>[['functionCall'=>['name'=>'count','args'=>[]]]]]],'tools'=>[['functionDeclarations'=>[['name'=>'count']]]]]);
 Http::assertSent(fn($r)=>$r['model']==='zed-hosted/gemini-3.8-flash' && $r['tools'][0]['function']['parameters']['type']==='object' && $r['messages'][0]['tool_calls'][0]['function']['arguments']==='{}');
 }
 public function test_list_tool_arguments_are_rejected():void {
 Http::fake(['*'=>Http::response(['choices'=>[['finish_reason'=>'tool_calls','message'=>['tool_calls'=>[['id'=>'a','function'=>['name'=>'count','arguments'=>'[]']]]]]]])]);
 $this->expectException(\RuntimeException::class); app(GeminiClient::class)->generate([]);
 }
 public function test_expired_deadline_precedes_pdf_or_missing_key():void {
 config(['services.omniroute.key'=>'','services.gemini.key'=>'']); Http::fake();
 try { app(GeminiClient::class)->generate(['contents'=>[['parts'=>[['inlineData'=>['mimeType'=>'application/pdf','data'=>'bad']]]]]],hrtime(true)/1e9-1); $this->fail(); }
 catch(\RuntimeException $e) { $this->assertSame(504,$e->getCode()); } Http::assertNothingSent();
 }
 public function test_parallel_same_name_ids_survive_reordered_responses():void {
 Http::fake(['*'=>Http::response(['choices'=>[['finish_reason'=>'stop','message'=>['content'=>'ok']]]])]);
 app(GeminiClient::class)->generate(['contents'=>[['role'=>'model','parts'=>[['functionCall'=>['name'=>'lookup','id'=>'a','args'=>[]]],['functionCall'=>['name'=>'lookup','id'=>'b','args'=>[]]]]],['parts'=>[['functionResponse'=>['name'=>'lookup','id'=>'b','response'=>[]]],['functionResponse'=>['name'=>'lookup','id'=>'a','response'=>[]]]]]]]);
 Http::assertSent(fn($r)=>$r['messages'][1]['tool_call_id']==='b' && $r['messages'][2]['tool_call_id']==='a');
 }
}
